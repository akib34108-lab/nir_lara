<?php

namespace App\Http\Controllers;

use App\Models\ShareHolders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ShareHoldersController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
    $query = ShareHolders::query();

    if ($request->filled('search')) {
        $search = $request->search;

        $query->where(function ($q) use ($search) {
            $q->where('shareholder_code', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('nid_number', 'like', "%{$search}%");
        });
    }

    $share_holders = $query->latest()->paginate(10);

    return view('share_holders.index', compact('share_holders'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('share_holders.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'shareholder_code' => [
                'required',
                'string',
                'max:255',
                'unique:share_holders,shareholder_code',
            ],
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'nid_number' => 'nullable|string|max:255',
            'date_of_birth' => 'nullable|date',
            'occupation' => 'nullable|string|max:255',
            'present_address' => 'nullable|string',
            'permanent_address' => 'nullable|string',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'status' => 'required|integer|in:1,2,3,4',
        ]);

        if ($request->hasFile('photo')) {
            $validated['photo'] = $request->file('photo')
                ->store('shareholders', 'public');
        }

        $validated['created_by'] = Auth::id();
        $validated['updated_by'] = Auth::id();

        ShareHolders::create($validated);

        return redirect()
            ->route('share-holders.index')
            ->with('success', 'Shareholder created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(ShareHolders $share_holder)
    {
        $share_holder->load([
            'creator',
            'updater',
            'flats',
            'investmentAgreements.installments' => fn ($query) => $query->withPaidAmount(),
            // 'payments',
        ]);

        return view('share_holders.show', compact('share_holder'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ShareHolders $share_holder)
    {
        return view('share_holders.edit', compact('share_holder'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, ShareHolders $share_holder)
    {
        $validated = $request->validate([
            'shareholder_code' => [
                'required',
                'string',
                'max:255',
                Rule::unique('share_holders', 'shareholder_code')
                    ->ignore($share_holder->id),
            ],
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'nid_number' => 'nullable|string|max:255',
            'date_of_birth' => 'nullable|date',
            'occupation' => 'nullable|string|max:255',
            'present_address' => 'nullable|string',
            'permanent_address' => 'nullable|string',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'status' => 'required|integer|in:1,2,3,4',
        ]);

        if ($request->hasFile('photo')) {

            if ($share_holder->photo &&
                Storage::disk('public')->exists($share_holder->photo)) {
                Storage::disk('public')->delete($share_holder->photo);
            }

            $validated['photo'] = $request->file('photo')
                ->store('shareholders', 'public');
        }

        $validated['updated_by'] = Auth::id();

        $share_holder->update($validated);

        return redirect()
            ->route('share-holders.index')
            ->with('success', 'Shareholder updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ShareHolders $share_holder)
    {
        $share_holder->delete();

        return redirect()
            ->route('share-holders.index')
            ->with('success', 'Shareholder deleted successfully.');
    }
}
