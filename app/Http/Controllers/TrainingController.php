<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\SiteWorker;
use App\Models\Training;
use App\Models\TrainingRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TrainingController extends Controller
{
    public function index(): View
    {
        return view('hr.training.index', [
            'trainings' => Training::with('records.employee', 'records.worker')->latest('starts_on')->paginate(20),
            'employees' => Employee::where('status', 'active')->orderBy('first_name')->get(),
            'workers' => SiteWorker::where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'provider' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'mandatory' => ['required', 'boolean'],
            'description' => ['nullable', 'string'],
        ]);
        Training::create(array_merge($validated, ['created_by' => $request->user()->id]));

        return back()->with('success', 'Training program created.');
    }

    public function recordParticipant(Request $request, Training $training): RedirectResponse
    {
        $validated = $request->validate([
            'person_type' => ['required', Rule::in(['employee', 'worker'])],
            'person_id' => ['required', 'integer'],
            'status' => ['required', Rule::in(['scheduled', 'completed', 'failed', 'cancelled'])],
            'completed_on' => ['nullable', 'date'],
            'certificate_expires_on' => ['nullable', 'date', 'after_or_equal:completed_on'],
            'remarks' => ['nullable', 'string'],
        ]);
        $personExists = $validated['person_type'] === 'employee'
            ? Employee::whereKey($validated['person_id'])->exists()
            : SiteWorker::whereKey($validated['person_id'])->exists();
        if (!$personExists) {
            return back()->withErrors(['person_id' => 'Select a valid employee or site worker.'])->withInput();
        }

        TrainingRecord::updateOrCreate(
            [
                'training_id' => $training->id,
                'employee_id' => $validated['person_type'] === 'employee' ? $validated['person_id'] : null,
                'site_worker_id' => $validated['person_type'] === 'worker' ? $validated['person_id'] : null,
            ],
            [
                'status' => $validated['status'],
                'completed_on' => $validated['completed_on'] ?? null,
                'certificate_expires_on' => $validated['certificate_expires_on'] ?? null,
                'remarks' => $validated['remarks'] ?? null,
            ]
        );

        return back()->with('success', 'Training record saved.');
    }

    public function update(Request $request, Training $training): RedirectResponse
    {
        $training->update($request->validate([
            'title' => ['required', 'string', 'max:255'],
            'provider' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'mandatory' => ['required', 'boolean'],
            'description' => ['nullable', 'string'],
        ]));

        return back()->with('success', 'Training program updated.');
    }
}
