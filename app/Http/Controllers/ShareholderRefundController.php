<?php

namespace App\Http\Controllers;

use App\Models\InvestmentAgreement;
use App\Models\InvestmentInstallment;
use App\Models\ShareholderPayment;
use App\Models\ShareholderPaymentAllocation;
use App\Models\ShareholderRefund;
use App\Models\ShareholderRefundAllocation;
use App\Models\ShareHolders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class ShareholderRefundController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'shareholder_id' => ['nullable', 'integer', 'exists:share_holders,id'],
            'investment_agreement_id' => ['nullable', 'integer', 'exists:investment_agreements,id'],
            'status' => ['nullable', Rule::in([ShareholderRefund::STATUS_COMPLETED, ShareholderRefund::STATUS_CANCELLED])],
            'refund_from' => ['nullable', 'date_format:Y-m-d'],
            'refund_to' => ['nullable', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $refunds = ShareholderRefund::query()
            ->with(['shareholder', 'agreement', 'payment'])
            ->when($validated['shareholder_id'] ?? null, fn ($query, $id) => $query->where('shareholder_id', $id))
            ->when($validated['investment_agreement_id'] ?? null, fn ($query, $id) => $query->where('investment_agreement_id', $id))
            ->when($validated['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($validated['refund_from'] ?? null, fn ($query, $date) => $query->whereDate('refund_date', '>=', $date))
            ->when($validated['refund_to'] ?? null, fn ($query, $date) => $query->whereDate('refund_date', '<=', $date))
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->where('refund_reference', 'like', "%{$search}%")
                    ->orWhere('transaction_reference', 'like', "%{$search}%")
                    ->orWhereHas('shareholder', fn ($shareholder) => $shareholder
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('shareholder_code', 'like', "%{$search}%"));
            })
            ->latest('refund_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('shareholder_refunds.index', [
            'refunds' => $refunds,
            'shareholders' => ShareHolders::query()->orderBy('name')->get(),
            'agreements' => InvestmentAgreement::query()->with('shareholder')->orderBy('agreement_no')->get(),
        ]);
    }

    public function create()
    {
        return view('shareholder_refunds.create', $this->formData());
    }

    public function store(Request $request)
    {
        $validated = $this->validatedRefundData($request);
        $documentPath = $request->hasFile('document')
            ? $request->file('document')->store('shareholder_refunds', 'public')
            : null;

        try {
            $refund = DB::transaction(function () use ($validated, $documentPath) {
                $agreement = InvestmentAgreement::query()
                    ->lockForUpdate()
                    ->findOrFail($validated['investment_agreement_id']);

                if ((int) $agreement->shareholder_id !== (int) $validated['shareholder_id']) {
                    throw ValidationException::withMessages([
                        'investment_agreement_id' => 'The selected agreement does not belong to the selected shareholder.',
                    ]);
                }

                $payment = ShareholderPayment::query()
                    ->lockForUpdate()
                    ->findOrFail($validated['shareholder_payment_id']);

                if (
                    (int) $payment->shareholder_id !== (int) $validated['shareholder_id']
                    || (int) $payment->investment_agreement_id !== (int) $agreement->getKey()
                ) {
                    throw ValidationException::withMessages([
                        'shareholder_payment_id' => 'The selected payment does not belong to this shareholder and agreement.',
                    ]);
                }

                $this->assertRefundFit($agreement, $payment, $validated['amount'], $validated['allocations']);

                $refund = ShareholderRefund::create([
                    'shareholder_id' => $agreement->shareholder_id,
                    'investment_agreement_id' => $agreement->getKey(),
                    'shareholder_payment_id' => $payment->getKey(),
                    'refund_reference' => 'RFD-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
                    'refund_date' => $validated['refund_date'],
                    'amount' => $validated['amount'],
                    'refund_method' => $validated['refund_method'],
                    'refund_reason' => $validated['refund_reason'],
                    'transaction_reference' => $validated['transaction_reference'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'document_path' => $documentPath,
                    'status' => ShareholderRefund::STATUS_COMPLETED,
                    'created_by' => Auth::id(),
                    'updated_by' => Auth::id(),
                ]);

                $this->createRefundAllocations($refund, $validated['allocations']);

                return $refund;
            });
        } catch (\Throwable $exception) {
            if ($documentPath) {
                Storage::disk('public')->delete($documentPath);
            }
            throw $exception;
        }

        return redirect()
            ->route('shareholder-refunds.show', $refund)
            ->with('success', 'Refund recorded successfully.');
    }

    public function show(ShareholderRefund $shareholderRefund)
    {
        $shareholderRefund->load([
            'shareholder',
            'agreement',
            'payment',
            'allocations.paymentAllocation.installment',
            'creator',
        ]);

        return view('shareholder_refunds.show', compact('shareholderRefund'));
    }

    public function edit(ShareholderRefund $shareholderRefund)
    {
        if ($shareholderRefund->status === ShareholderRefund::STATUS_CANCELLED) {
            return redirect()
                ->route('shareholder-refunds.show', $shareholderRefund)
                ->withErrors(['refund' => 'Cancelled refunds cannot be edited.']);
        }

        $shareholderRefund->load(['shareholder', 'agreement', 'payment.allocations.installment', 'allocations']);

        return view('shareholder_refunds.edit', $this->formData($shareholderRefund));
    }

    public function update(Request $request, ShareholderRefund $shareholderRefund)
    {
        if ($shareholderRefund->status === ShareholderRefund::STATUS_CANCELLED) {
            return redirect()
                ->route('shareholder-refunds.show', $shareholderRefund)
                ->withErrors(['refund' => 'Cancelled refunds cannot be edited.']);
        }

        $validated = $this->validatedRefundData($request);
        $oldDocumentPath = $shareholderRefund->document_path;
        $documentPath = $request->hasFile('document')
            ? $request->file('document')->store('shareholder_refunds', 'public')
            : $oldDocumentPath;

        try {
            DB::transaction(function () use ($validated, $documentPath, $shareholderRefund) {
                $refund = ShareholderRefund::query()->lockForUpdate()->findOrFail($shareholderRefund->getKey());
                $agreement = InvestmentAgreement::query()->lockForUpdate()->findOrFail($validated['investment_agreement_id']);

                if ((int) $agreement->shareholder_id !== (int) $validated['shareholder_id']) {
                    throw ValidationException::withMessages([
                        'investment_agreement_id' => 'The selected agreement does not belong to the selected shareholder.',
                    ]);
                }

                $payment = ShareholderPayment::query()->lockForUpdate()->findOrFail($validated['shareholder_payment_id']);
                if (
                    (int) $payment->shareholder_id !== (int) $validated['shareholder_id']
                    || (int) $payment->investment_agreement_id !== (int) $agreement->getKey()
                ) {
                    throw ValidationException::withMessages([
                        'shareholder_payment_id' => 'The selected payment does not belong to this shareholder and agreement.',
                    ]);
                }

                $this->assertRefundFit($agreement, $payment, $validated['amount'], $validated['allocations'], $refund->getKey());

                foreach ($refund->allocations as $allocation) {
                    $allocation->delete();
                }

                $refund->update([
                    'shareholder_id' => $agreement->shareholder_id,
                    'investment_agreement_id' => $agreement->getKey(),
                    'shareholder_payment_id' => $payment->getKey(),
                    'refund_date' => $validated['refund_date'],
                    'amount' => $validated['amount'],
                    'refund_method' => $validated['refund_method'],
                    'refund_reason' => $validated['refund_reason'],
                    'transaction_reference' => $validated['transaction_reference'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'document_path' => $documentPath,
                    'updated_by' => Auth::id(),
                ]);

                $this->createRefundAllocations($refund, $validated['allocations']);
            });
        } catch (\Throwable $exception) {
            if ($documentPath !== $oldDocumentPath) {
                Storage::disk('public')->delete($documentPath);
            }
            throw $exception;
        }

        if ($documentPath !== $oldDocumentPath && $oldDocumentPath) {
            Storage::disk('public')->delete($oldDocumentPath);
        }

        return redirect()
            ->route('shareholder-refunds.show', $shareholderRefund)
            ->with('success', 'Refund updated successfully.');
    }

    public function cancel(ShareholderRefund $shareholderRefund)
    {
        if ($shareholderRefund->status === ShareholderRefund::STATUS_CANCELLED) {
            return redirect()->route('shareholder-refunds.show', $shareholderRefund)
                ->withErrors(['refund' => 'This refund has already been cancelled.']);
        }

        DB::transaction(function () use ($shareholderRefund) {
            $refund = ShareholderRefund::query()->lockForUpdate()->findOrFail($shareholderRefund->getKey());
            foreach ($refund->allocations as $allocation) {
                $allocation->delete();
            }
            $refund->update([
                'status' => ShareholderRefund::STATUS_CANCELLED,
                'cancelled_by' => Auth::id(),
                'cancelled_at' => now(),
                'updated_by' => Auth::id(),
            ]);
        });

        return redirect()
            ->route('shareholder-refunds.show', $shareholderRefund)
            ->with('success', 'Refund cancelled and installment balances restored.');
    }

    private function validatedRefundData(Request $request): array
    {
        $validated = $request->validate([
            'shareholder_id' => ['required', Rule::exists('share_holders', 'id')->whereNull('deleted_at')],
            'investment_agreement_id' => ['required', Rule::exists('investment_agreements', 'id')->whereNull('deleted_at')],
            'shareholder_payment_id' => ['required', Rule::exists('shareholder_payments', 'id')->whereNull('deleted_at')],
            'refund_date' => ['required', 'date_format:Y-m-d'],
            'refund_method' => ['required', Rule::in(array_keys(ShareholderRefund::METHODS))],
            'refund_reason' => ['required', 'string', 'max:255'],
            'transaction_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'allocations' => ['required', 'array'],
            'allocations.*' => ['nullable', 'numeric', 'gt:0', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/'],
        ]);

        $allocations = [];
        foreach ($validated['allocations'] ?? [] as $allocationId => $amount) {
            if ($amount !== null && $amount !== '') {
                if (! ctype_digit((string) $allocationId)) {
                    throw ValidationException::withMessages(['allocations' => 'The selected allocation list is invalid.']);
                }
                $allocations[(int) $allocationId] = (string) $amount;
            }
        }

        if ($allocations === []) {
            throw ValidationException::withMessages([
                'allocations' => 'Select at least one payment allocation to refund.',
            ]);
        }

        $refundAmountCents = array_sum(array_map(
            fn (string $amount) => InvestmentInstallment::toCents($amount),
            $allocations
        ));
        if ($refundAmountCents > InvestmentInstallment::toCents('9999999999999.99')) {
            throw ValidationException::withMessages([
                'allocations' => 'The total refund exceeds the maximum supported refund amount.',
            ]);
        }

        $validated['allocations'] = $allocations;
        $validated['amount'] = InvestmentInstallment::fromCents($refundAmountCents);

        return $validated;
    }

    private function assertRefundFit(
        InvestmentAgreement $agreement,
        ShareholderPayment $payment,
        string $refundAmount,
        array $allocations,
        ?int $exceptRefundId = null
    ): void {
        $refundCents = InvestmentInstallment::toCents($refundAmount);

        $completedRefundCents = InvestmentInstallment::toCents((string) (
            ShareholderRefund::query()
                ->where('shareholder_payment_id', $payment->getKey())
                ->where('status', ShareholderRefund::STATUS_COMPLETED)
                ->when($exceptRefundId, fn ($query) => $query->whereKeyNot($exceptRefundId))
                ->sum('amount') ?? '0'
        ));
        $eligibleCents = InvestmentInstallment::toCents((string) $payment->amount) - $completedRefundCents;
        if ($refundCents > $eligibleCents) {
            throw ValidationException::withMessages([
                'allocations' => 'The refund exceeds the remaining refundable amount of the selected payment.',
            ]);
        }

        $allocationIds = array_keys($allocations);
        $paymentAllocations = ShareholderPaymentAllocation::query()
            ->where('shareholder_payment_id', $payment->getKey())
            ->whereIn('id', $allocationIds)
            ->whereHas('installment', fn ($query) => $query
                ->where('investment_agreement_id', $agreement->getKey()))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($paymentAllocations->count() !== count($allocationIds)) {
            throw ValidationException::withMessages([
                'allocations' => 'Every refunded allocation must belong to the selected payment and agreement.',
            ]);
        }

        foreach ($allocations as $allocationId => $amount) {
            $previousRefundCents = InvestmentInstallment::toCents((string) (
                ShareholderRefundAllocation::query()
                    ->where('shareholder_payment_allocation_id', $allocationId)
                    ->whereHas('refund', function ($query) use ($exceptRefundId) {
                        $query->where('status', ShareholderRefund::STATUS_COMPLETED)
                            ->when($exceptRefundId, fn ($query) => $query->whereKeyNot($exceptRefundId));
                    })
                    ->sum('amount') ?? '0'
            ));
            $originalCents = InvestmentInstallment::toCents((string) $paymentAllocations->get($allocationId)->amount);
            $requestedCents = InvestmentInstallment::toCents($amount);

            if ($requestedCents + $previousRefundCents > $originalCents) {
                throw ValidationException::withMessages([
                    "allocations.{$allocationId}" => 'The refund exceeds the remaining refundable amount for this installment allocation.',
                ]);
            }
        }
    }

    private function createRefundAllocations(ShareholderRefund $refund, array $allocations): void
    {
        foreach ($allocations as $allocationId => $amount) {
            $refund->allocations()->create([
                'shareholder_payment_allocation_id' => $allocationId,
                'amount' => $amount,
            ]);
        }
    }

    private function formData(?ShareholderRefund $refund = null): array
    {
        $payments = ShareholderPayment::query()
            ->with(['shareholder', 'agreement', 'allocations.installment'])
            ->whereNull('deleted_at')
            ->latest('payment_date')
            ->get();

        $currentAllocations = $refund
            ? $refund->allocations->pluck('amount', 'shareholder_payment_allocation_id')
            : collect();
        $paymentAllocations = $payments->flatMap(fn (ShareholderPayment $payment) => $payment->allocations);
        $allocationIds = $paymentAllocations->pluck('id')->all();
        $previousRefunds = ShareholderRefundAllocation::query()
            ->whereIn('shareholder_payment_allocation_id', $allocationIds)
            ->whereHas('refund', function ($query) use ($refund) {
                $query->where('status', ShareholderRefund::STATUS_COMPLETED)
                    ->when($refund, fn ($query) => $query->whereKeyNot($refund->getKey()));
            })
            ->selectRaw('shareholder_payment_allocation_id, SUM(amount) as refunded_amount')
            ->groupBy('shareholder_payment_allocation_id')
            ->pluck('refunded_amount', 'shareholder_payment_allocation_id');

        $refundBalances = [];
        foreach ($paymentAllocations as $allocation) {
            $refundedCents = InvestmentInstallment::toCents(
                (string) ($previousRefunds->get($allocation->getKey()) ?? '0')
            );
            $availableCents = InvestmentInstallment::toCents((string) $allocation->amount) - $refundedCents;

            if ($availableCents > 0) {
                $refundBalances[$allocation->getKey()] = InvestmentInstallment::fromCents($availableCents);
            }
        }

        return [
            'refund' => $refund,
            'shareholders' => ShareHolders::query()->orderBy('name')->get(),
            'agreements' => InvestmentAgreement::query()->with('shareholder')->orderBy('agreement_no')->get(),
            'payments' => $payments,
            'currentAllocations' => $currentAllocations,
            'refundBalances' => $refundBalances,
        ];
    }
}
