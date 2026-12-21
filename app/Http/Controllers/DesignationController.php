<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Designation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DesignationController extends Controller
{
    public function index(): View
    {
        return view('hr.designations.index', [
            'designations' => Designation::with('department')->withCount('employees')->orderBy('name')->paginate(20),
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Designation::create($request->validate([
            'department_id' => ['required', 'exists:departments,id'],
            'name' => ['required', 'string', 'max:255', Rule::unique('designations', 'name')->where('department_id', $request->input('department_id'))],
            'description' => ['nullable', 'string'],
        ]));

        return back()->with('success', 'Designation created.');
    }

    public function update(Request $request, Designation $designation): RedirectResponse
    {
        $designation->update($request->validate([
            'department_id' => ['required', 'exists:departments,id'],
            'name' => ['required', 'string', 'max:255', Rule::unique('designations', 'name')->where('department_id', $request->input('department_id'))->ignore($designation->id)],
            'description' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ]));

        return back()->with('success', 'Designation updated.');
    }

    public function destroy(Designation $designation): RedirectResponse
    {
        if ($designation->employees()->exists()) {
            return back()->withErrors(['designation' => 'A designation assigned to employees cannot be deleted. Deactivate it instead.']);
        }

        $designation->delete();

        return back()->with('success', 'Designation deleted.');
    }
}
