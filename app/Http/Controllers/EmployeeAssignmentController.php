<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeAssignment;
use App\Models\Projects;
use App\Models\SiteWorker;
use App\Models\Sites;
use App\Models\WorkerAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeAssignmentController extends Controller
{
    public function index(): View
    {
        return view('hr.assignments.index', [
            'employeeAssignments' => EmployeeAssignment::with(['employee', 'project', 'site'])->latest('starts_on')->paginate(20, ['*'], 'employees_page'),
            'workerAssignments' => WorkerAssignment::with(['worker', 'project', 'site'])->latest('starts_on')->paginate(20, ['*'], 'workers_page'),
            'employees' => Employee::where('status', 'active')->orderBy('first_name')->get(),
            'workers' => SiteWorker::where('status', 'active')->orderBy('name')->get(),
            'projects' => Projects::orderBy('project_name')->get(),
            'sites' => Sites::orderBy('project_name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'person_type' => ['required', Rule::in(['employee', 'worker'])],
            'person_id' => ['required', 'integer'],
            'portfolio_type' => ['required', Rule::in(['project', 'site'])],
            'portfolio_id' => ['required', 'integer'],
            'assignment_role' => ['nullable', 'string', 'max:100'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
        ]);

        $personExists = $validated['person_type'] === 'employee'
            ? Employee::whereKey($validated['person_id'])->where('status', 'active')->exists()
            : SiteWorker::whereKey($validated['person_id'])->where('status', 'active')->exists();
        $portfolioExists = $validated['portfolio_type'] === 'project'
            ? Projects::whereKey($validated['portfolio_id'])->exists()
            : Sites::whereKey($validated['portfolio_id'])->exists();

        if (!$personExists || !$portfolioExists) {
            return back()->withErrors(['assignment' => 'Select an active person and an existing project or site.'])->withInput();
        }

        $model = $validated['person_type'] === 'employee' ? EmployeeAssignment::class : WorkerAssignment::class;
        $personKey = $validated['person_type'] === 'employee' ? 'employee_id' : 'site_worker_id';
        $targetKey = $validated['portfolio_type'] === 'project' ? 'project_id' : 'site_id';
        $assignment = [
            $personKey => $validated['person_id'],
            'project_id' => null,
            'site_id' => null,
            'assignment_role' => $validated['assignment_role'] ?? null,
            'starts_on' => $validated['starts_on'],
            'ends_on' => $validated['ends_on'] ?? null,
            'assigned_by' => $request->user()->id,
        ];
        $assignment[$targetKey] = $validated['portfolio_id'];

        $overlap = $model::where($personKey, $validated['person_id'])
            ->where($targetKey, $validated['portfolio_id'])
            ->whereDate('starts_on', '<=', $validated['ends_on'] ?? '9999-12-31')
            ->where(function ($query) use ($validated) {
                $query->whereNull('ends_on')
                    ->orWhereDate('ends_on', '>=', $validated['starts_on']);
            })
            ->exists();
        if ($overlap) {
            return back()->withErrors(['assignment' => 'This person already has an overlapping assignment to that project or site.'])->withInput();
        }

        DB::transaction(fn () => $model::create($assignment));

        return back()->with('success', 'Assignment created.');
    }

    public function end(Request $request, string $personType, int $assignment): RedirectResponse
    {
        abort_unless(in_array($personType, ['employee', 'worker'], true), 404);
        $validated = $request->validate(['ends_on' => ['required', 'date']]);
        $model = $personType === 'employee'
            ? EmployeeAssignment::findOrFail($assignment)
            : WorkerAssignment::findOrFail($assignment);

        if ($model->ends_on && $validated['ends_on'] < $model->starts_on->toDateString()) {
            return back()->withErrors(['ends_on' => 'The assignment end date cannot be before its start date.']);
        }

        $model->update(['ends_on' => $validated['ends_on']]);

        return back()->with('success', 'Assignment end date updated.');
    }
}
