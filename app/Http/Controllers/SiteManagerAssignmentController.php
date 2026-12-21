<?php

namespace App\Http\Controllers;

use App\Models\SiteManagerAssignment;
use App\Models\Sites;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiteManagerAssignmentController extends Controller
{
    public function index(): View
    {
        return view('hr.site-managers.index', [
            'assignments' => SiteManagerAssignment::with(['site', 'manager'])->latest('starts_on')->paginate(20),
            'sites' => Sites::orderBy('project_name')->get(),
            'managers' => User::permission('attendance-verify-project')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'site_id' => ['required', 'exists:sites,id'],
            'user_id' => ['required', 'exists:users,id'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
        ]);

        $manager = User::permission('attendance-verify-project')->whereKey($validated['user_id'])->exists();
        if (!$manager) {
            return back()->withErrors(['user_id' => 'Select a user with the Project Manager role.'])->withInput();
        }

        $overlap = SiteManagerAssignment::where('site_id', $validated['site_id'])
            ->where('user_id', $validated['user_id'])
            ->whereDate('starts_on', '<=', $validated['ends_on'] ?? '9999-12-31')
            ->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $validated['starts_on']))
            ->exists();
        if ($overlap) {
            return back()->withErrors(['user_id' => 'This manager already has an overlapping assignment to the selected site.'])->withInput();
        }

        SiteManagerAssignment::create(array_merge($validated, ['assigned_by' => $request->user()->id]));

        return back()->with('success', 'Site manager assignment added.');
    }

    public function update(Request $request, SiteManagerAssignment $siteManagerAssignment): RedirectResponse
    {
        $validated = $request->validate([
            'ends_on' => ['required', 'date', 'after_or_equal:'.$siteManagerAssignment->starts_on->toDateString()],
        ]);
        $siteManagerAssignment->update($validated);

        return back()->with('success', 'Site manager assignment updated.');
    }
}
