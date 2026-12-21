<?php

namespace App\Http\Controllers;

use App\Models\JobApplication;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RecruitmentController extends Controller
{
    public function index(): View
    {
        return view('hr.recruitment.index', [
            'applications' => JobApplication::with('employee')->latest()->paginate(30),
            'employees' => Employee::orderBy('first_name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'applicant_name' => ['required', 'string', 'max:255'],
            'position_applied_for' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            'notes' => ['nullable', 'string'],
        ]);
        $cvPath = isset($validated['cv']) ? $validated['cv']->store('hr/recruitment/cvs', 'local') : null;
        if (isset($validated['cv']) && $cvPath === false) {
            throw new \RuntimeException('The applicant CV could not be stored.');
        }

        JobApplication::create([
            'applicant_name' => $validated['applicant_name'],
            'position_applied_for' => $validated['position_applied_for'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'cv_storage_path' => $cvPath,
            'notes' => $validated['notes'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Job application recorded.');
    }

    public function update(Request $request, JobApplication $jobApplication): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['applied', 'screening', 'interview', 'offered', 'hired', 'rejected'])],
            'notes' => ['nullable', 'string'],
            'employee_id' => ['nullable', 'exists:employees,id'],
        ]);
        $jobApplication->update($validated);

        return back()->with('success', 'Application status updated.');
    }

    public function download(JobApplication $jobApplication)
    {
        abort_unless($jobApplication->cv_storage_path, 404);

        return Storage::disk('local')->download($jobApplication->cv_storage_path);
    }

    public function destroy(JobApplication $jobApplication): RedirectResponse
    {
        if ($jobApplication->cv_storage_path) {
            $disk = Storage::disk('local');
            if ($disk->exists($jobApplication->cv_storage_path) && !$disk->delete($jobApplication->cv_storage_path)) {
                throw new \RuntimeException('The applicant CV could not be deleted from private storage.');
            }
        }
        $jobApplication->delete();

        return back()->with('success', 'Job application deleted.');
    }
}
