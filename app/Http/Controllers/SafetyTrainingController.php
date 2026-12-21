<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\SafetyTrainingRecord;
use App\Models\SiteWorker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SafetyTrainingController extends Controller
{
    public function index(): View
    {
        return view('hr.safety.index', [
            'records' => SafetyTrainingRecord::with(['employee', 'worker'])->latest('trained_on')->paginate(30),
            'employees' => Employee::where('status', 'active')->orderBy('first_name')->get(),
            'workers' => SiteWorker::where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'person_type' => ['required', Rule::in(['employee', 'worker'])],
            'person_id' => ['required', 'integer'],
            'training_title' => ['required', 'string', 'max:255'],
            'trained_on' => ['required', 'date'],
            'expires_on' => ['nullable', 'date', 'after_or_equal:trained_on'],
            'provider' => ['nullable', 'string', 'max:255'],
            'result' => ['required', Rule::in(['completed', 'passed', 'failed'])],
            'remarks' => ['nullable', 'string'],
        ]);
        $personExists = $validated['person_type'] === 'employee'
            ? Employee::whereKey($validated['person_id'])->exists()
            : SiteWorker::whereKey($validated['person_id'])->exists();
        if (!$personExists) {
            return back()->withErrors(['person_id' => 'Select a valid employee or site worker.'])->withInput();
        }

        SafetyTrainingRecord::create([
            'employee_id' => $validated['person_type'] === 'employee' ? $validated['person_id'] : null,
            'site_worker_id' => $validated['person_type'] === 'worker' ? $validated['person_id'] : null,
            'training_title' => $validated['training_title'],
            'trained_on' => $validated['trained_on'],
            'expires_on' => $validated['expires_on'] ?? null,
            'provider' => $validated['provider'] ?? null,
            'result' => $validated['result'],
            'remarks' => $validated['remarks'] ?? null,
            'recorded_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Safety training record saved.');
    }
}
