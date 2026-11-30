<?php

namespace App\Http\Controllers;

use App\Models\InvestmentAgreement;
use App\Models\ShareHolders;
use App\Models\FloorFlat;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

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

        $flats = FloorFlat::whereNotNull('shareholder_id')
            ->with('floor')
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
    public function store(Request $request)
    {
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
                'unique:investment_agreements,agreement_no',
            ],

            'agreement_date' => [
                'required',
                'date',
            ],

            'total_amount' => [
                'required',
                'numeric',
                'min:0.01',
            ],

            'down_payment' => [
                'nullable',
                'numeric',
                'min:0',
                'lte:total_amount',
            ],

            'payment_duration' => [
                'nullable',
                'integer',
                'min:1',
            ],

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
            $validated['agreement_file'] = $request
                ->file('agreement_file')
                ->store('investment_agreements', 'public');
        }

        $validated['down_payment'] = $validated['down_payment'] ?? 0;
        $validated['created_by'] = Auth::id();
        $validated['updated_by'] = Auth::id();

        InvestmentAgreement::create($validated);

        return redirect()
            ->route('investment-agreements.index')
            ->with('success', 'Investment Agreement created successfully.');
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
        ]);

        return view(
            'investment_agreements.show',
            compact('investmentAgreement')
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

            'total_amount' => [
                'required',
                'numeric',
                'min:0.01',
            ],

            'down_payment' => [
                'nullable',
                'numeric',
                'min:0',
                'lte:total_amount',
            ],

            'payment_duration' => [
                'nullable',
                'integer',
                'min:1',
            ],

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
}
