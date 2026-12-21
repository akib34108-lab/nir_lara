<?php

namespace App\Http\Controllers;

use App\Models\InvestmentAgreement;
use App\Models\InvestmentInstallment;
use App\Models\ShareholderPayment;
use App\Models\ShareholderPaymentAllocation;
use App\Models\ShareHolders;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ShareholderPaymentController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'shareholder_id' => ['nullable', 'integer', 'exists:share_holders,id'],
            'investment_agreement_id' => ['nullable', 'integer', 'exists:investment_agreements,id'],
            'payment_method' => ['nullable', Rule::in(array_keys(ShareholderPayment::METHODS))],
            'allocation_status' => ['nullable', Rule::in(ShareholderPayment::ALLOCATION_STATUSES)],
            'payment_from' => ['nullable', 'date_format:Y-m-d'],
            'payment_to' => ['nullable', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        if (
            ! empty($validated['payment_from'])
            && ! empty($validated['payment_to'])
            && $validated['payment_from'] > $validated['payment_to']
        ) {
            throw ValidationException::withMessages([
                'payment_from' => 'The start date must be on or before the end date.',
            ]);
        }

        $query = ShareholderPayment::query()
            ->with(['shareholder', 'agreement'])
            ->withAllocatedAmount();

        if (! empty($validated['shareholder_id'])) {
            $query->where('shareholder_id', $validated['shareholder_id']);
        }

        if (! empty($validated['investment_agreement_id'])) {
            $query->where('investment_agreement_id', $validated['investment_agreement_id']);
        }

        if (! empty($validated['payment_method'])) {
            $query->where('payment_method', $validated['payment_method']);
        }

        if (! empty($validated['payment_from'])) {
            $query->whereDate('payment_date', '>=', $validated['payment_from']);
        }

        if (! empty($validated['payment_to'])) {
            $query->whereDate('payment_date', '<=', $validated['payment_to']);
        }

        if (! empty($validated['allocation_status'])) {
            $query->withAllocationStatus($validated['allocation_status']);
        }

        if (! empty($validated['search'])) {
            $search = $validated['search'];
            preg_match('/^PAY-(\d+)$/i', trim($search), $paymentReferenceMatch);
            $query->where(function (Builder $builder) use ($search, $paymentReferenceMatch) {
                $builder->where('transaction_reference', 'like', "%{$search}%")
                    ->orWhere('id', 'like', "%{$search}%")
                    ->orWhereHas('shareholder', function (Builder $shareholderQuery) use ($search) {
                        $shareholderQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('shareholder_code', 'like', "%{$search}%");
                    })
                    ->orWhereHas('agreement', fn (Builder $agreementQuery) => $agreementQuery
                        ->where('agreement_no', 'like', "%{$search}%"));

                if (isset($paymentReferenceMatch[1])) {
                    $builder->orWhere('id', (int) $paymentReferenceMatch[1]);
                }
            });
        }

        $payments = $query
            ->latest('payment_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $summary = $this->financialSummary();
        $shareholders = ShareHolders::query()->orderBy('name')->get();
        $agreements = InvestmentAgreement::query()
            ->with('shareholder')
            ->whereHas('installments')
            ->orderBy('agreement_no')
            ->get();

        return view('shareholder_payments.index', compact(
            'payments',
            'summary',
            'shareholders',
            'agreements'
        ));
    }

    public function create()
    {
        return view('shareholder_payments.create', $this->formData());
    }

    public function store(Request $request)
    {
        $validated = $this->validatedPaymentData($request);
        $allocationAmounts = $this->allocationAmounts($validated['allocations']);
        $receiptPath = $request->hasFile('receipt')
            ? $request->file('receipt')->store('shareholder_payments', 'public')
            : null;

        try {
            $payment = DB::transaction(function () use ($validated, $allocationAmounts, $receiptPath) {
                $agreement = InvestmentAgreement::query()
                    ->lockForUpdate()
                    ->findOrFail($validated['investment_agreement_id']);

                if ((int) $agreement->shareholder_id !== (int) $validated['shareholder_id']) {
                    throw ValidationException::withMessages([
                        'investment_agreement_id' => 'The selected agreement does not belong to the selected shareholder.',
                    ]);
                }

                $this->assertAllocationsFit(
                    $agreement,
                    $allocationAmounts
                );

                $payment = ShareholderPayment::create([
                    'shareholder_id' => $agreement->shareholder_id,
                    'investment_agreement_id' => $agreement->getKey(),
                    'payment_date' => $validated['payment_date'],
                    'amount' => $validated['amount'],
                    'payment_method' => $validated['payment_method'],
                    'transaction_reference' => $validated['transaction_reference'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'receipt_path' => $receiptPath,
                    'created_by' => Auth::id(),
                    'updated_by' => Auth::id(),
                ]);

                $this->createAllocations($payment, $allocationAmounts);

                return $payment;
            });
        } catch (Throwable $exception) {
            $this->removeUploadedReceiptAfterFailure($receiptPath, $exception);
            throw $exception;
        }

        return redirect()
            ->route('shareholder-payments.show', $payment)
            ->with('success', 'Shareholder payment recorded successfully.');
    }

    public function show(ShareholderPayment $shareholderPayment)
    {
        $shareholderPayment->load([
            'shareholder',
            'agreement',
            'allocations.installment',
            'creator',
            'updater',
        ]);

        return view('shareholder_payments.show', compact('shareholderPayment'));
    }

    public function edit(ShareholderPayment $shareholderPayment)
    {
        $shareholderPayment->load(['shareholder', 'agreement', 'allocations']);

        return view('shareholder_payments.edit', $this->formData($shareholderPayment));
    }

    public function update(Request $request, ShareholderPayment $shareholderPayment)
    {
        if ($shareholderPayment->refunds()->where('status', 'Completed')->exists()) {
            throw ValidationException::withMessages([
                'payment' => 'A payment with completed refunds cannot be edited. Cancel the refunds first.',
            ]);
        }

        $validated = $this->validatedPaymentData($request, $shareholderPayment);
        $allocationAmounts = $this->allocationAmounts($validated['allocations']);
        $oldReceiptPath = $shareholderPayment->receipt_path;
        $receiptPath = $request->hasFile('receipt')
            ? $request->file('receipt')->store('shareholder_payments', 'public')
            : $oldReceiptPath;

        try {
            DB::transaction(function () use (
                $validated,
                $allocationAmounts,
                $receiptPath,
                $shareholderPayment
            ) {
                $payment = ShareholderPayment::query()
                    ->lockForUpdate()
                    ->findOrFail($shareholderPayment->getKey());
                $agreement = InvestmentAgreement::query()
                    ->lockForUpdate()
                    ->findOrFail($validated['investment_agreement_id']);

                if ((int) $agreement->shareholder_id !== (int) $validated['shareholder_id']) {
                    throw ValidationException::withMessages([
                        'investment_agreement_id' => 'The selected agreement does not belong to the selected shareholder.',
                    ]);
                }

                $this->assertAllocationsFit(
                    $agreement,
                    $allocationAmounts,
                    $payment->getKey()
                );

                foreach ($payment->allocations as $allocation) {
                    $allocation->delete();
                }

                $payment->update([
                    'shareholder_id' => $agreement->shareholder_id,
                    'investment_agreement_id' => $agreement->getKey(),
                    'payment_date' => $validated['payment_date'],
                    'amount' => $validated['amount'],
                    'payment_method' => $validated['payment_method'],
                    'transaction_reference' => $validated['transaction_reference'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'receipt_path' => $receiptPath,
                    'updated_by' => Auth::id(),
                ]);

                $this->createAllocations($payment, $allocationAmounts);
            });
        } catch (Throwable $exception) {
            if ($receiptPath !== $oldReceiptPath) {
                $this->removeUploadedReceiptAfterFailure($receiptPath, $exception);
            }

            throw $exception;
        }

        if ($receiptPath !== $oldReceiptPath && $oldReceiptPath && ! Storage::disk('public')->delete($oldReceiptPath)) {
            throw new RuntimeException('The previous payment receipt could not be removed after the payment was updated.');
        }

        return redirect()
            ->route('shareholder-payments.show', $shareholderPayment)
            ->with('success', 'Shareholder payment updated successfully.');
    }

    public function destroy(ShareholderPayment $shareholderPayment)
    {
        if ($shareholderPayment->refunds()->where('status', 'Completed')->exists()) {
            throw ValidationException::withMessages([
                'payment' => 'A payment with completed refunds cannot be deleted.',
            ]);
        }

        DB::transaction(function () use ($shareholderPayment) {
            $payment = ShareholderPayment::query()
                ->lockForUpdate()
                ->findOrFail($shareholderPayment->getKey());

            foreach ($payment->allocations as $allocation) {
                $allocation->delete();
            }

            $payment->delete();
        });

        return redirect()
            ->route('shareholder-payments.index')
            ->with('success', 'Shareholder payment deleted successfully.');
    }

    private function validatedPaymentData(Request $request, ?ShareholderPayment $payment = null): array
    {
        $transactionReferenceRule = Rule::unique('shareholder_payments', 'transaction_reference');
        if ($payment) {
            $transactionReferenceRule->ignore($payment->getKey());
        }

        $validated = $request->validate([
            'shareholder_id' => [
                'required',
                Rule::exists('share_holders', 'id')->whereNull('deleted_at'),
            ],
            'investment_agreement_id' => [
                'required',
                Rule::exists('investment_agreements', 'id')->whereNull('deleted_at'),
            ],
            'payment_date' => ['required', 'date_format:Y-m-d'],
            'payment_method' => ['required', Rule::in(array_keys(ShareholderPayment::METHODS))],
            'transaction_reference' => [
                'nullable',
                'string',
                'max:255',
                $transactionReferenceRule,
            ],
            'notes' => ['nullable', 'string'],
            'receipt' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'allocations' => ['required', 'array'],
            'allocations.*' => [
                'nullable',
                'numeric',
                'gt:0',
                'max:9999999999999.99',
                'regex:/^\\d{1,13}(?:\\.\\d{1,2})?$/',
            ],
        ]);

        $allocationAmounts = $this->allocationAmounts($validated['allocations']);
        if ($allocationAmounts === []) {
            throw ValidationException::withMessages([
                'allocations' => 'Allocate a positive amount to at least one installment.',
            ]);
        }

        $paymentAmountCents = array_sum(array_map(
            fn (string $amount) => InvestmentInstallment::toCents($amount),
            $allocationAmounts
        ));

        if ($paymentAmountCents > InvestmentInstallment::toCents('9999999999999.99')) {
            throw ValidationException::withMessages([
                'allocations' => 'The total allocated amount exceeds the maximum supported payment amount.',
            ]);
        }

        $validated['amount'] = InvestmentInstallment::fromCents($paymentAmountCents);

        return $validated;
    }

    private function allocationAmounts(array $allocations): array
    {
        $amounts = [];

        foreach ($allocations as $installmentId => $amount) {
            if ($amount === null || $amount === '') {
                continue;
            }

            if (! ctype_digit((string) $installmentId) || (int) $installmentId < 1) {
                throw ValidationException::withMessages([
                    'allocations' => 'The selected installment list is invalid.',
                ]);
            }

            $amounts[(int) $installmentId] = (string) $amount;
        }

        return $amounts;
    }

    private function assertAllocationsFit(
        InvestmentAgreement $agreement,
        array $allocationAmounts,
        ?int $exceptPaymentId = null
    ): void {
        $installmentIds = array_keys($allocationAmounts);
        $installments = InvestmentInstallment::query()
            ->where('investment_agreement_id', $agreement->getKey())
            ->whereIn('id', $installmentIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($installments->count() !== count($installmentIds)) {
            throw ValidationException::withMessages([
                'allocations' => 'Every allocation must belong to an installment in the selected agreement.',
            ]);
        }

        $otherAllocations = ShareholderPaymentAllocation::query()
            ->whereIn('investment_installment_id', $installmentIds)
            ->when(
                $exceptPaymentId,
                fn (Builder $query) => $query->where('shareholder_payment_id', '<>', $exceptPaymentId)
            )
            ->selectRaw('investment_installment_id, SUM(amount) as allocated_amount')
            ->groupBy('investment_installment_id')
            ->pluck('allocated_amount', 'investment_installment_id');

        foreach ($allocationAmounts as $installmentId => $amount) {
            $installment = $installments->get($installmentId);
            $previouslyAllocatedCents = InvestmentInstallment::toCents(
                (string) ($otherAllocations->get($installmentId) ?? '0')
            );
            $outstandingCents = InvestmentInstallment::toCents((string) $installment->amount)
                - $previouslyAllocatedCents;

            if (InvestmentInstallment::toCents($amount) > $outstandingCents) {
                throw ValidationException::withMessages([
                    "allocations.{$installmentId}" => "The allocation exceeds installment #{$installment->installment_no}'s outstanding balance.",
                ]);
            }
        }
    }

    private function createAllocations(ShareholderPayment $payment, array $allocationAmounts): void
    {
        foreach ($allocationAmounts as $installmentId => $amount) {
            $payment->allocations()->create([
                'investment_installment_id' => $installmentId,
                'amount' => $amount,
                'created_by' => Auth::id(),
            ]);
        }
    }

    private function formData(?ShareholderPayment $payment = null): array
    {
        $agreements = InvestmentAgreement::query()
            ->with('shareholder')
            ->whereHas('installments')
            ->orderBy('agreement_no')
            ->get();

        if ($payment && ! $agreements->contains('id', $payment->investment_agreement_id)) {
            $agreements->push($payment->agreement);
        }

        $agreementIds = $agreements->pluck('id')->filter()->all();
        $installments = InvestmentInstallment::query()
            ->whereIn('investment_agreement_id', $agreementIds)
            ->with('agreement')
            ->withPaidAmount()
            ->orderBy('investment_agreement_id')
            ->orderBy('installment_no')
            ->get();

        $currentAllocations = $payment
            ? $payment->allocations->groupBy('investment_installment_id')
                ->map(fn (Collection $allocations) => InvestmentInstallment::fromCents(array_sum(
                    $allocations->map(
                        fn (ShareholderPaymentAllocation $allocation) => InvestmentInstallment::toCents(
                            (string) $allocation->amount
                        )
                    )->all()
                )))
            : collect();

        $allocationBalances = [];
        foreach ($installments as $installment) {
            $currentAllocatedCents = InvestmentInstallment::toCents(
                (string) ($currentAllocations->get($installment->getKey()) ?? '0')
            );
            $outstandingCents = InvestmentInstallment::toCents((string) $installment->amount)
                - InvestmentInstallment::toCents($installment->paid_amount)
                + $currentAllocatedCents;

            if ($outstandingCents > 0 || $currentAllocatedCents > 0) {
                $allocationBalances[$installment->getKey()] = InvestmentInstallment::fromCents($outstandingCents);
            }
        }

        return [
            'payment' => $payment,
            'shareholders' => ShareHolders::query()->orderBy('name')->get(),
            'agreements' => $agreements,
            'installments' => $installments->filter(
                fn (InvestmentInstallment $installment) => array_key_exists($installment->getKey(), $allocationBalances)
            ),
            'allocationBalances' => $allocationBalances,
            'currentAllocations' => $currentAllocations,
        ];
    }

    private function financialSummary(): array
    {
        $totalPayments = (string) ShareholderPayment::query()->sum('amount');
        $totalAllocated = (string) ShareholderPaymentAllocation::query()->sum('amount');
        $paymentCents = InvestmentInstallment::toCents($totalPayments);
        $allocatedCents = InvestmentInstallment::toCents($totalAllocated);
        $totalInvestment = (string) InvestmentAgreement::query()->sum('total_amount');

        return [
            'total_payments' => InvestmentInstallment::fromCents($paymentCents),
            'total_allocated' => InvestmentInstallment::fromCents($allocatedCents),
            'unallocated' => InvestmentInstallment::fromCents($paymentCents - $allocatedCents),
            'total_outstanding' => InvestmentInstallment::fromCents(
                InvestmentInstallment::toCents($totalInvestment) - $paymentCents
            ),
        ];
    }

    private function removeUploadedReceiptAfterFailure(?string $receiptPath, Throwable $exception): void
    {
        if ($receiptPath && ! Storage::disk('public')->delete($receiptPath)) {
            throw new RuntimeException(
                'The uploaded payment receipt could not be removed after the payment failed to save.',
                0,
                $exception
            );
        }
    }
}
