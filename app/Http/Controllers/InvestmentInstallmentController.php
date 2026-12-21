<?php

namespace App\Http\Controllers;

use App\Models\InvestmentAgreement;
use App\Models\InvestmentInstallment;
use App\Models\ShareHolders;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InvestmentInstallmentController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'shareholder_id' => ['nullable', 'integer', 'exists:share_holders,id'],
            'investment_agreement_id' => ['nullable', 'integer', 'exists:investment_agreements,id'],
            'status' => ['nullable', Rule::in(InvestmentInstallment::STATUSES)],
            'due_from' => ['nullable', 'date_format:Y-m-d'],
            'due_to' => ['nullable', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        if (
            ! empty($validated['due_from'])
            && ! empty($validated['due_to'])
            && $validated['due_from'] > $validated['due_to']
        ) {
            throw ValidationException::withMessages([
                'due_from' => 'The start date must be on or before the end date.',
            ]);
        }

        $summaryQuery = InvestmentInstallment::query()
            ->with(['agreement.shareholder']);

        if (! empty($validated['shareholder_id'])) {
            $summaryQuery->whereHas(
                'agreement',
                fn (Builder $query) => $query->where('shareholder_id', $validated['shareholder_id'])
            );
        }

        if (! empty($validated['investment_agreement_id'])) {
            $summaryQuery->where('investment_agreement_id', $validated['investment_agreement_id']);
        }

        if (! empty($validated['due_from'])) {
            $summaryQuery->whereDate('due_date', '>=', $validated['due_from']);
        }

        if (! empty($validated['due_to'])) {
            $summaryQuery->whereDate('due_date', '<=', $validated['due_to']);
        }

        if (! empty($validated['search'])) {
            $search = $validated['search'];
            $summaryQuery->where(function (Builder $query) use ($search) {
                $query->where('installment_no', 'like', "%{$search}%")
                    ->orWhereHas('agreement', function (Builder $agreementQuery) use ($search) {
                        $agreementQuery->where('agreement_no', 'like', "%{$search}%")
                            ->orWhereHas('shareholder', function (Builder $shareholderQuery) use ($search) {
                                $shareholderQuery->where('name', 'like', "%{$search}%")
                                    ->orWhere('shareholder_code', 'like', "%{$search}%");
                            });
                    });
            });
        }

        $query = clone $summaryQuery;
        if (! empty($validated['status'])) {
            $query->withStatus($validated['status']);
        }

        $installments = $query
            ->with(['agreement.shareholder'])
            ->withPaidAmount()
            ->orderBy('due_date')
            ->orderBy('investment_agreement_id')
            ->orderBy('installment_no')
            ->paginate(10)
            ->withQueryString();

        $summary = $this->summary($summaryQuery);
        $shareholders = ShareHolders::query()->orderBy('name')->get();
        $agreements = InvestmentAgreement::query()
            ->with('shareholder')
            ->orderBy('agreement_no')
            ->get();

        return view('investment_installments.index', compact(
            'installments',
            'summary',
            'shareholders',
            'agreements'
        ));
    }

    public function create()
    {
        $shareholders = ShareHolders::query()->orderBy('name')->get();
        $agreements = InvestmentAgreement::query()
            ->where('status', 1)
            ->with('shareholder')
            ->withSum('installments', 'amount')
            ->withMax('installments', 'installment_no')
            ->orderBy('agreement_no')
            ->get();

        return view('investment_installments.create', compact('shareholders', 'agreements'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'shareholder_id' => [
                'required',
                Rule::exists('share_holders', 'id')->whereNull('deleted_at'),
            ],
            'investment_agreement_id' => [
                'required',
                Rule::exists('investment_agreements', 'id')
                    ->where('status', 1)
                    ->whereNull('deleted_at'),
            ],
            'installments' => ['required', 'array', 'min:1'],
            'installments.*' => ['required', 'array:installment_no,amount,due_date,note'],
            'installments.*.installment_no' => ['required', 'integer', 'min:1'],
            'installments.*.amount' => [
                'required',
                'numeric',
                'gt:0',
                'max:9999999999999.99',
                'regex:/^\\d{1,13}(?:\\.\\d{1,2})?$/',
            ],
            'installments.*.due_date' => ['required', 'date_format:Y-m-d'],
            'installments.*.note' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($validated) {
            $agreement = InvestmentAgreement::query()
                ->where('status', 1)
                ->where('shareholder_id', $validated['shareholder_id'])
                ->lockForUpdate()
                ->findOrFail($validated['investment_agreement_id']);

            $this->assertScheduleIsValid($agreement, $validated['installments']);

            foreach ($validated['installments'] as $row) {
                $agreement->installments()->create([
                    'installment_no' => $row['installment_no'],
                    'amount' => $row['amount'],
                    'due_date' => $row['due_date'],
                    'note' => $row['note'] ?? null,
                    'created_by' => Auth::id(),
                    'updated_by' => Auth::id(),
                ]);
            }
        });

        return redirect()
            ->route('investment-installments.index')
            ->with('success', 'Investment installments created successfully.');
    }

    public function show(InvestmentInstallment $investmentInstallment)
    {
        $investmentInstallment->load(['agreement.shareholder', 'creator', 'updater']);
        $agreementInstallments = $investmentInstallment->agreement->installments()
            ->with(['agreement.shareholder'])
            ->withPaidAmount()
            ->get();
        $summary = $investmentInstallment->agreement->installmentSummary();

        return view('investment_installments.show', compact(
            'investmentInstallment',
            'agreementInstallments',
            'summary'
        ));
    }

    public function edit(InvestmentInstallment $investmentInstallment)
    {
        $investmentInstallment->load('agreement.shareholder');
        $shareholders = ShareHolders::query()->orderBy('name')->get();
        $agreements = InvestmentAgreement::query()
            ->where('status', 1)
            ->with('shareholder')
            ->orderBy('agreement_no')
            ->get();

        if (! $agreements->contains('id', $investmentInstallment->investment_agreement_id)) {
            $agreements->push($investmentInstallment->agreement);
        }

        $hasAllocations = $investmentInstallment->hasPaymentAllocations();
        $paidAmount = $investmentInstallment->paid_amount;

        return view('investment_installments.edit', compact(
            'investmentInstallment',
            'shareholders',
            'agreements',
            'hasAllocations',
            'paidAmount'
        ));
    }

    public function update(Request $request, InvestmentInstallment $investmentInstallment)
    {
        $validated = $request->validate([
            'shareholder_id' => [
                'required',
                Rule::exists('share_holders', 'id')->whereNull('deleted_at'),
            ],
            'investment_agreement_id' => [
                'required',
                Rule::exists('investment_agreements', 'id')->whereNull('deleted_at'),
            ],
            'installment_no' => ['required', 'integer', 'min:1'],
            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'max:9999999999999.99',
                'regex:/^\\d{1,13}(?:\\.\\d{1,2})?$/',
            ],
            'due_date' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($validated, $investmentInstallment) {
            $installment = InvestmentInstallment::query()
                ->lockForUpdate()
                ->findOrFail($investmentInstallment->getKey());
            $originalAgreementId = $installment->investment_agreement_id;
            $targetAgreementId = (int) $validated['investment_agreement_id'];

            $agreementIds = collect([$originalAgreementId, $targetAgreementId])
                ->unique()
                ->sort()
                ->values();
            $lockedAgreements = InvestmentAgreement::query()
                ->whereIn('id', $agreementIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $agreement = $lockedAgreements->get($targetAgreementId);
            if (! $agreement || (int) $agreement->shareholder_id !== (int) $validated['shareholder_id']) {
                throw ValidationException::withMessages([
                    'investment_agreement_id' => 'The selected agreement does not belong to the selected shareholder.',
                ]);
            }

            $hasAllocations = $installment->hasPaymentAllocations();
            if ($hasAllocations) {
                if (
                    $targetAgreementId !== (int) $originalAgreementId
                    || (int) $validated['installment_no'] !== (int) $installment->installment_no
                ) {
                    throw ValidationException::withMessages([
                        'investment_agreement_id' => 'The agreement and installment number cannot change after a payment allocation exists.',
                    ]);
                }

                if (
                    InvestmentInstallment::toCents($validated['amount'])
                    < InvestmentInstallment::toCents($installment->paid_amount)
                ) {
                    throw ValidationException::withMessages([
                        'amount' => 'The installment amount cannot be less than the amount already allocated.',
                    ]);
                }
            }

            if (
                $targetAgreementId !== (int) $originalAgreementId
                && (int) $agreement->status !== 1
            ) {
                throw ValidationException::withMessages([
                    'investment_agreement_id' => 'Installments can only be moved to an active agreement.',
                ]);
            }

            $this->assertScheduleIsValid(
                $agreement,
                [[
                    'installment_no' => $validated['installment_no'],
                    'amount' => $validated['amount'],
                    'due_date' => $validated['due_date'],
                ]],
                $installment->getKey(),
                false
            );

            $installment->update([
                'investment_agreement_id' => $targetAgreementId,
                'installment_no' => $validated['installment_no'],
                'amount' => $validated['amount'],
                'due_date' => $validated['due_date'],
                'note' => $validated['note'] ?? null,
                'updated_by' => Auth::id(),
            ]);
        });

        return redirect()
            ->route('investment-installments.show', $investmentInstallment)
            ->with('success', 'Investment installment updated successfully.');
    }

    public function destroy(InvestmentInstallment $investmentInstallment)
    {
        DB::transaction(function () use ($investmentInstallment) {
            $installment = InvestmentInstallment::query()
                ->lockForUpdate()
                ->findOrFail($investmentInstallment->getKey());

            if ($installment->hasPaymentAllocations()) {
                throw ValidationException::withMessages([
                    'installment' => 'An installment with a payment allocation cannot be deleted.',
                ]);
            }

            $installment->delete();
        });

        return redirect()
            ->route('investment-installments.index')
            ->with('success', 'Investment installment deleted successfully.');
    }

    private function assertScheduleIsValid(
        InvestmentAgreement $agreement,
        array $newRows,
        ?int $excludeInstallmentId = null,
        bool $batchInput = true
    ): void {
        $existingRows = $agreement->installments()
            ->when(
                $excludeInstallmentId,
                fn (Builder $query) => $query->where('id', '<>', $excludeInstallmentId)
            )
            ->lockForUpdate()
            ->get(['id', 'installment_no', 'amount', 'due_date']);
        $reservedNumbers = InvestmentInstallment::withTrashed()
            ->where('investment_agreement_id', $agreement->getKey())
            ->when(
                $excludeInstallmentId,
                fn (Builder $query) => $query->where('id', '<>', $excludeInstallmentId)
            )
            ->pluck('installment_no')
            ->map(fn ($number) => (int) $number)
            ->all();

        $installmentsByNumber = [];
        $scheduledCents = 0;

        foreach ($existingRows as $existingRow) {
            $installmentsByNumber[$existingRow->installment_no] = $existingRow->due_date->toDateString();
            $scheduledCents += InvestmentInstallment::toCents((string) $existingRow->amount);
        }

        foreach ($newRows as $index => $row) {
            $number = (int) $row['installment_no'];
            if (in_array($number, $reservedNumbers, true) || array_key_exists($number, $installmentsByNumber)) {
                $errorKey = $batchInput ? "installments.{$index}.installment_no" : 'installment_no';
                throw ValidationException::withMessages([
                    $errorKey => 'This installment number is already used for the selected agreement.',
                ]);
            }

            $installmentsByNumber[$number] = $row['due_date'];
            $scheduledCents += InvestmentInstallment::toCents((string) $row['amount']);
        }

        $remainingInvestmentCents = InvestmentInstallment::toCents((string) $agreement->total_amount)
            - InvestmentInstallment::toCents((string) ($agreement->down_payment ?? '0.00'));

        if ($scheduledCents > $remainingInvestmentCents) {
            $errorKey = $batchInput ? 'installments' : 'amount';
            throw ValidationException::withMessages([
                $errorKey => 'The scheduled installment total cannot exceed the agreement balance after down payment.',
            ]);
        }

        ksort($installmentsByNumber);
        $previousDueDate = null;
        foreach ($installmentsByNumber as $dueDate) {
            if ($previousDueDate !== null && $dueDate < $previousDueDate) {
                $errorKey = $batchInput ? 'installments' : 'due_date';
                throw ValidationException::withMessages([
                    $errorKey => 'Due dates must be in chronological order by installment number.',
                ]);
            }

            $previousDueDate = $dueDate;
        }
    }

    private function summary(Builder $query): array
    {
        $agreementIds = (clone $query)->distinct()->pluck('investment_agreement_id');
        $totalInvestment = (string) InvestmentAgreement::withTrashed()
            ->whereIn('id', $agreementIds)
            ->sum('total_amount');
        $totalDownPayment = (string) InvestmentAgreement::withTrashed()
            ->whereIn('id', $agreementIds)
            ->sum('down_payment');

        return InvestmentInstallment::summarize($query, $totalInvestment, $totalDownPayment);
    }
}
