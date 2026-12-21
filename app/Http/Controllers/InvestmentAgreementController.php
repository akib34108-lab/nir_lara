<?php

namespace App\Http\Controllers;

use App\Models\InvestmentAgreement;
use App\Models\ShareHolders;
use App\Models\FloorFlat;
use App\Models\Sites;
use App\Services\InvestmentInstallmentScheduleService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class InvestmentAgreementController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = InvestmentAgreement::with([
            'shareholder',
            'flat',
        ]);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('agreement_no', 'like', "%{$search}%")
                    ->orWhereHas('shareholder', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")
                            ->orWhere('shareholder_code', 'like', "%{$search}%");
                    })
                    ->orWhereHas('flat', function ($fq) use ($search) {
                        $fq->where('flat_number', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    });
            });
        }

        $investment_agreements = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view(
            'investment_agreements.index',
            compact('investment_agreements')
        );
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $shareholders = ShareHolders::where('status', 1)
            ->orderBy('name')
            ->get();

        $flats = FloorFlat::eligibleForShareAllocation()
            ->whereNull('shareholder_id')
            ->whereDoesntHave('investmentAgreements', fn (Builder $query) => $query->whereIn('status', [1, 2]))
            ->with('floor.building.site')
            ->orderBy('flat_number')
            ->get();

        return view('investment_agreements.create', compact(
            'shareholders',
            'flats'
        ));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, InvestmentInstallmentScheduleService $scheduleService)
    {
        $validated = $request->validate([
            'shareholder_id' => [
                'required',
                Rule::exists('share_holders', 'id')
                    ->where('status', 1)
                    ->whereNull('deleted_at'),
            ],

            'flat_id' => [
                'required',
                Rule::exists('floor_flats', 'id')
                    ->whereNull('shareholder_id')
                    ->whereNull('deleted_at'),
            ],

            'agreement_no' => [
                'required',
                'string',
                'max:255',
                'unique:investment_agreements,agreement_no',
            ],

            'agreement_date' => [
                'required',
                'date',
            ],

            'down_payment' => [
                'required',
                'numeric',
                'min:0',
                'max:9999999999999.99',
                'regex:/^\\d{1,13}(?:\\.\\d{1,2})?$/',
            ],

            'payment_duration' => ['required', 'integer', 'in:6,12,18,24,30,36'],
            'allocation_change_confirmed' => ['nullable', 'boolean'],

            'status' => [
                'required',
                'integer',
                'in:1,2,3',
            ],

            'agreement_file' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],

            'description' => [
                'nullable',
                'string',
            ],
        ]);

        $filePath = $request->hasFile('agreement_file')
            ? $request->file('agreement_file')->store('investment_agreements', 'public')
            : null;

        try {
            DB::transaction(function () use ($validated, $request, $filePath, $scheduleService) {
                $flat = FloorFlat::eligibleForShareAllocation()
                    ->whereNull('shareholder_id')
                    ->whereDoesntHave('investmentAgreements', fn (Builder $query) => $query->whereIn('status', [1, 2]))
                    ->whereKey($validated['flat_id'])
                    ->lockForUpdate()
                    ->firstOrFail();
                $flat->load('floor.building.site');

                $site = Sites::query()
                    ->whereKey($flat->floor->building->site_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $allocation = $this->allocationData($flat, $site);

                if ($allocation['requires_confirmation'] && ! $request->boolean('allocation_change_confirmed')) {
                    throw ValidationException::withMessages([
                        'allocation_change_confirmed' => $allocation['confirmation_message'],
                    ]);
                }

                if ($this->amountToCents($validated['down_payment']) > $this->amountToCents($allocation['contribution_amount'])) {
                    throw ValidationException::withMessages([
                        'down_payment' => 'The down payment cannot exceed the calculated Flat contribution amount.',
                    ]);
                }

                $flat->update([
                    'shareholder_id' => $validated['shareholder_id'],
                    'ownership_percentage' => $allocation['share_percentage'],
                ]);

                $agreement = InvestmentAgreement::create([
                    'shareholder_id' => $validated['shareholder_id'],
                    'flat_id' => $flat->id,
                    'site_id_snapshot' => $site->id,
                    'agreement_no' => $validated['agreement_no'],
                    'agreement_date' => $validated['agreement_date'],
                    'total_amount' => $allocation['contribution_amount'],
                    'share_percentage' => $allocation['share_percentage'],
                    'project_budget_snapshot' => $allocation['project_budget'],
                    'allocation_flat_count' => $allocation['total_flats'],
                    'down_payment' => $validated['down_payment'],
                    'payment_duration' => $validated['payment_duration'],
                    'status' => $validated['status'],
                    'agreement_file' => $filePath,
                    'description' => $validated['description'] ?? null,
                    'created_by' => Auth::id(),
                    'updated_by' => Auth::id(),
                ]);

                $scheduleService->generateForAgreement($agreement);
            });
        } catch (Throwable $exception) {
            if ($filePath && ! Storage::disk('public')->delete($filePath)) {
                throw new RuntimeException(
                    'The uploaded agreement file could not be removed after the agreement failed to save.',
                    0,
                    $exception
                );
            }

            throw $exception;
        }

        return redirect()
            ->route('investment-agreements.index')
            ->with('success', 'Investment Agreement created successfully.');
    }

    public function allocation(FloorFlat $flat)
    {
        $flat = FloorFlat::eligibleForShareAllocation()
            ->whereNull('shareholder_id')
            ->whereDoesntHave('investmentAgreements', fn (Builder $query) => $query->whereIn('status', [1, 2]))
            ->with('floor.building.site')
            ->findOrFail($flat->id);

        return response()->json($this->allocationData($flat, $flat->floor->building->site));
    }

    /**
     * Display the specified resource.
     */
    public function show(InvestmentAgreement $investmentAgreement)
    {
        $investmentAgreement->load([
            'shareholder',
            'flat.floor',
            'creator',
            'updater',
            'installments' => fn ($query) => $query->withPaidAmount(),
        ]);
        $installmentSummary = $investmentAgreement->installmentSummary();

        return view(
            'investment_agreements.show',
            compact('investmentAgreement', 'installmentSummary')
        );
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(InvestmentAgreement $investmentAgreement)
    {
        $shareholders = ShareHolders::orderBy('name')->get();

        $flats = FloorFlat::whereNotNull('shareholder_id')
            ->with('floor')
            ->orderBy('flat_number')
            ->get();

        return view('investment_agreements.edit', compact(
            'investmentAgreement',
            'shareholders',
            'flats'
        ));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(
        Request $request,
        InvestmentAgreement $investmentAgreement
    ) {
        $validated = $request->validate([
            'shareholder_id' => [
                'required',
                'exists:share_holders,id',
            ],

            'flat_id' => [
                'required',
                Rule::exists('floor_flats', 'id')
                    ->where('shareholder_id', $request->shareholder_id),
            ],

            'agreement_no' => [
                'required',
                'string',
                'max:255',
                Rule::unique('investment_agreements', 'agreement_no')
                    ->ignore($investmentAgreement->id),
            ],

            'agreement_date' => [
                'required',
                'date',
            ],

            'total_amount'      => ['required', 'numeric', 'min:1'],
            
            'down_payment'      => ['required', 'numeric', 'min:0', 'lte:total_amount'],

            'payment_duration' => ['required', 'integer', 'in:6,12,18,24,30,36'],

            'status' => [
                'required',
                'integer',
                'in:1,2,3',
            ],

            'agreement_file' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],

            'description' => [
                'nullable',
                'string',
            ],
        ]);

        if ($request->hasFile('agreement_file')) {

            // Delete previous agreement file
            if (
                $investmentAgreement->agreement_file &&
                Storage::disk('public')->exists(
                    $investmentAgreement->agreement_file
                )
            ) {
                Storage::disk('public')->delete(
                    $investmentAgreement->agreement_file
                );
            }

            // Upload new agreement file
            $validated['agreement_file'] = $request
                ->file('agreement_file')
                ->store('investment_agreements', 'public');
        }

        $validated['down_payment'] = $validated['down_payment'] ?? 0;
        $validated['updated_by'] = Auth::id();

        $investmentAgreement->update($validated);

        return redirect()
            ->route('investment-agreements.index')
            ->with('success', 'Investment Agreement updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(InvestmentAgreement $investmentAgreement)
    {
        // Delete agreement file
        if (
            $investmentAgreement->agreement_file &&
            Storage::disk('public')->exists(
                $investmentAgreement->agreement_file
            )
        ) {
            Storage::disk('public')->delete(
                $investmentAgreement->agreement_file
            );
        }

        // Soft delete agreement
        $investmentAgreement->delete();

        return redirect()
            ->route('investment-agreements.index')
            ->with('success', 'Investment Agreement deleted successfully.');
    }

    private function allocationData(FloorFlat $flat, ?Sites $site): array
    {
        if (! $site || ! is_numeric($site->estimated_project_budget)) {
            throw ValidationException::withMessages([
                'flat_id' => 'The selected Flat must belong to a Site with a valid Project Budget.',
            ]);
        }

        $budgetCents = $this->amountToCents((string) $site->estimated_project_budget);
        $totalFlats = $this->eligibleFlatQueryForSite($site->id)->count();

        if ($budgetCents <= 0 || $totalFlats <= 0) {
            throw ValidationException::withMessages([
                'flat_id' => 'The selected Site must have a positive Project Budget and at least one eligible Flat.',
            ]);
        }

        $contributionCents = intdiv($budgetCents, $totalFlats);
        if (($budgetCents % $totalFlats) * 2 >= $totalFlats) {
            $contributionCents++;
        }

        if ($contributionCents <= 0) {
            throw ValidationException::withMessages([
                'flat_id' => 'The Site Project Budget is too small to allocate a positive contribution to every Flat.',
            ]);
        }

        $projectBudget = $this->centsToAmount($budgetCents);
        $requiresConfirmation = $this->requiresAllocationConfirmation(
            $site->id,
            $totalFlats,
            $projectBudget
        );
        $confirmationMessage = 'The Site allocation differs from existing agreement snapshots. Existing agreements will remain unchanged; confirm to use the current Site allocation for this new agreement.';

        return [
            'site' => $site->project_name,
            'building' => $flat->floor->building->name,
            'floor' => $flat->floor->name,
            'flat' => $flat->flat_number,
            'project_budget' => $projectBudget,
            'total_flats' => $totalFlats,
            'share_percentage' => number_format(100 / $totalFlats, 8, '.', ''),
            'contribution_amount' => $this->centsToAmount($contributionCents),
            'requires_confirmation' => $requiresConfirmation,
            'confirmation_message' => $requiresConfirmation ? $confirmationMessage : null,
        ];
    }

    private function eligibleFlatQueryForSite(int $siteId): Builder
    {
        return FloorFlat::eligibleForShareAllocation()
            ->whereHas('floor.building', fn (Builder $query) => $query->where('site_id', $siteId));
    }

    private function requiresAllocationConfirmation(int $siteId, int $totalFlats, string $projectBudget): bool
    {
        $latestAgreement = InvestmentAgreement::query()
            ->whereIn('status', [1, 2])
            ->where(function (Builder $query) use ($siteId) {
                $query->where('site_id_snapshot', $siteId)
                    ->orWhere(function (Builder $legacyQuery) use ($siteId) {
                        $legacyQuery->whereNull('site_id_snapshot')
                            ->whereHas('flat', function (Builder $flatQuery) use ($siteId) {
                                $flatQuery->withTrashed()
                                    ->whereHas('floor', function (Builder $floorQuery) use ($siteId) {
                                        $floorQuery->withTrashed()
                                            ->whereHas('building', fn (Builder $buildingQuery) => $buildingQuery
                                                ->withTrashed()
                                                ->where('site_id', $siteId));
                                    });
                            });
                    });
            })
            ->orderByDesc('id')
            ->first();

        if (! $latestAgreement) {
            return false;
        }

        return $latestAgreement->allocation_flat_count === null
            || (int) $latestAgreement->allocation_flat_count !== $totalFlats
            || $latestAgreement->share_percentage === null
            || (string) $latestAgreement->share_percentage !== number_format(100 / $totalFlats, 8, '.', '')
            || $latestAgreement->project_budget_snapshot === null
            || $this->amountToCents((string) $latestAgreement->project_budget_snapshot)
                !== $this->amountToCents($projectBudget);
    }

    private function amountToCents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }



    private function centsToAmount(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
