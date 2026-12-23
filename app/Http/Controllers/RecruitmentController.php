<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\JobApplication;
use App\Models\JobInterview;
use App\Models\JobVacancy;
use App\Services\EmployeeCreator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RecruitmentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'vacancy_id' => ['nullable', 'integer', 'exists:job_vacancies,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'status' => ['nullable', Rule::in(['applied', 'screening', 'interview', 'offered', 'hired', 'rejected'])],
            'applied_from' => ['nullable', 'date'],
            'applied_until' => ['nullable', 'date'],
        ]);
        if (isset($filters['applied_from'], $filters['applied_until'])
            && $filters['applied_until'] < $filters['applied_from']) {
            throw ValidationException::withMessages([
                'applied_until' => 'The end date must be on or after the start date.',
            ]);
        }

        $applications = JobApplication::with(['vacancy.department', 'employee'])
            ->when($request->filled('search'), function (Builder $query) use ($request) {
                $search = trim($request->string('search')->toString());
                $query->where(function (Builder $builder) use ($search) {
                    $builder->where('applicant_name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%');
                });
            })
            ->when($request->filled('vacancy_id'), fn (Builder $query) => $query->where('job_vacancy_id', $request->integer('vacancy_id')))
            ->when($request->filled('department_id'), fn (Builder $query) => $query->whereHas('vacancy', fn (Builder $vacancies) => $vacancies->where('department_id', $request->integer('department_id'))))
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('applied_from'), fn (Builder $query) => $query->whereDate('applied_at', '>=', $request->input('applied_from')))
            ->when($request->filled('applied_until'), fn (Builder $query) => $query->whereDate('applied_at', '<=', $request->input('applied_until')))
            ->latest('applied_at')
            ->paginate(20)
            ->withQueryString();

        return view('hr.recruitment.index', [
            'applications' => $applications,
            'vacancies' => JobVacancy::orderBy('job_title')->get(),
            'departments' => Department::orderBy('name')->get(),
            'openVacancies' => JobVacancy::acceptingApplications()->orderBy('job_title')->get(),
            'applicationStats' => JobApplication::query()
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
            'totalApplicationCount' => JobApplication::count(),
            'publishedVacancyCount' => JobVacancy::where('status', 'published')->count(),
        ]);
    }

    public function show(JobApplication $jobApplication): View
    {
        $jobApplication->load([
            'vacancy.department',
            'vacancy.designation',
            'employee.department',
            'employee.designation',
            'interviews' => fn ($query) => $query->orderByDesc('interview_date')->orderByDesc('interview_time'),
        ]);

        return view('hr.recruitment.show', [
            'application' => $jobApplication,
            'employees' => Employee::orderBy('first_name')->orderBy('last_name')->get(),
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'designations' => Designation::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (is_string($request->input('email')) && $request->filled('email')) {
            $request->merge(['email' => mb_strtolower(trim($request->input('email')))]);
        }

        $validated = $request->validate([
            'job_vacancy_id' => ['required', 'integer', 'exists:job_vacancies,id'],
            'applicant_name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('job_applications', 'email')->where(fn ($query) => $query->where('job_vacancy_id', $request->input('job_vacancy_id'))),
            ],
            'phone' => ['required', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'educational_qualification' => ['nullable', 'string', 'max:1000'],
            'years_of_experience' => ['nullable', 'numeric', 'min:0', 'max:80'],
            'cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            'cover_letter' => ['nullable', 'string', 'max:20000'],
            'notes' => ['nullable', 'string', 'max:20000'],
        ]);

        $vacancy = JobVacancy::acceptingApplications()->find($validated['job_vacancy_id']);
        if (! $vacancy) {
            throw ValidationException::withMessages([
                'job_vacancy_id' => 'Applications can only be recorded for published vacancies that have not expired.',
            ]);
        }

        $cvPath = isset($validated['cv']) ? $validated['cv']->store('hr/recruitment/cvs', 'local') : null;
        if (isset($validated['cv']) && $cvPath === false) {
            throw new \RuntimeException('The applicant CV could not be stored.');
        }

        unset($validated['cv']);
        JobApplication::create(array_merge($validated, [
            'position_applied_for' => $vacancy->job_title,
            'cv_storage_path' => $cvPath,
            'applied_at' => now(),
            'created_by' => $request->user()->id,
        ]));

        return redirect()->route('job-applications.index')->with('success', 'Job application recorded.');
    }

    public function update(Request $request, JobApplication $jobApplication): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['applied', 'screening', 'interview', 'offered', 'hired', 'rejected'])],
            'notes' => ['nullable', 'string', 'max:20000'],
            'employee_id' => ['sometimes', 'nullable', 'integer', 'exists:employees,id'],
        ]);

        DB::transaction(function () use ($validated, $jobApplication) {
            $application = JobApplication::whereKey($jobApplication->id)->lockForUpdate()->firstOrFail();
            $employeeId = $validated['employee_id'] ?? $application->employee_id;
            if ($employeeId !== null && $validated['status'] !== 'hired') {
                throw ValidationException::withMessages([
                    'employee_id' => 'Only hired applicants can be linked to an employee.',
                ]);
            }

            $application->update($validated);
        });

        return back()->with('success', 'Application updated.');
    }

    public function createEmployee(Request $request, JobApplication $jobApplication, EmployeeCreator $employeeCreator): RedirectResponse
    {
        $application = $jobApplication->loadMissing('vacancy');
        if ($application->status !== 'hired') {
            throw ValidationException::withMessages([
                'status' => 'Only hired applicants can be linked to an employee.',
            ]);
        }
        if ($application->employee_id) {
            throw ValidationException::withMessages([
                'employee_id' => 'This application is already linked to an employee.',
            ]);
        }
        if (! $application->vacancy) {
            throw ValidationException::withMessages([
                'job_vacancy_id' => 'This application has no linked job vacancy.',
            ]);
        }

        $attributes = $request->only([
            'first_name',
            'last_name',
            'gender',
            'date_of_birth',
            'nid_number',
            'address',
            'joining_date',
            'designation_id',
            'monthly_salary',
            'overtime_hourly_rate',
            'bank_account',
            'emergency_contact',
        ]);
        $attributes['email'] = $application->email;
        $attributes['phone'] = $request->input('phone', $application->phone);
        $attributes['address'] = $request->input('address', $application->address);
        $attributes['department_id'] = $application->vacancy->department_id;
        $attributes['designation_id'] = $application->vacancy->designation_id ?? $request->input('designation_id');
        $attributes['joining_date'] = $request->input('joining_date', now()->toDateString());
        $attributes['monthly_salary'] = $request->input('monthly_salary', 0);
        $attributes['employment_type'] = $application->vacancy->employment_type;
        $attributes['status'] = 'active';
        $name = preg_split('/\s+/', trim($application->applicant_name), 2) ?: [];
        $attributes['first_name'] = $request->input('first_name', $name[0] ?? $application->applicant_name);
        $attributes['last_name'] = $request->input('last_name', $name[1] ?? '');

        $validated = Validator::make($attributes, $employeeCreator->rules())->validate();

        DB::transaction(function () use ($jobApplication, $validated, $employeeCreator) {
            $application = JobApplication::whereKey($jobApplication->id)->lockForUpdate()->firstOrFail();
            if ($application->status !== 'hired') {
                throw ValidationException::withMessages([
                    'status' => 'Only hired applicants can be linked to an employee.',
                ]);
            }
            if ($application->employee_id) {
                throw ValidationException::withMessages([
                    'employee_id' => 'This application is already linked to an employee.',
                ]);
            }

            $employee = $employeeCreator->create($validated);
            $application->employee()->associate($employee);
            $application->save();
        });

        return back()->with('success', 'Employee created and linked to the hired applicant.');
    }

    public function storeInterview(Request $request, JobApplication $jobApplication): RedirectResponse
    {
        $validated = $this->validateInterview($request);
        $validated['created_by'] = $request->user()->id;
        $jobApplication->interviews()->create($validated);

        return back()->with('success', 'Interview scheduled.');
    }

    public function updateInterview(Request $request, JobApplication $jobApplication, JobInterview $interview): RedirectResponse
    {
        abort_unless($interview->job_application_id === $jobApplication->id, 404);
        $interview->update($this->validateInterview($request));

        return back()->with('success', 'Interview updated.');
    }

    public function destroyInterview(JobApplication $jobApplication, JobInterview $interview): RedirectResponse
    {
        abort_unless($interview->job_application_id === $jobApplication->id, 404);
        $interview->delete();

        return back()->with('success', 'Interview deleted.');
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
            if ($disk->exists($jobApplication->cv_storage_path) && ! $disk->delete($jobApplication->cv_storage_path)) {
                throw new \RuntimeException('The applicant CV could not be deleted from private storage.');
            }
        }
        $jobApplication->delete();

        return redirect()->route('job-applications.index')->with('success', 'Job application deleted.');
    }

    public function vacancies(): View
    {
        return view('hr.recruitment.vacancies.index', [
            'vacancies' => JobVacancy::with(['department', 'designation'])
                ->withCount('applications')
                ->orderByDesc('created_at')
                ->paginate(20),
        ]);
    }

    public function createVacancy(): View
    {
        return $this->vacancyForm();
    }

    public function storeVacancy(Request $request): RedirectResponse
    {
        JobVacancy::create($this->validateVacancy($request));

        return redirect()->route('job-vacancies.index')->with('success', 'Job vacancy created.');
    }

    public function showVacancy(JobVacancy $jobVacancy): View
    {
        return view('hr.recruitment.vacancies.show', [
            'vacancy' => $jobVacancy->load(['department', 'designation']),
            'applications' => $jobVacancy->applications()->with('employee')->latest('applied_at')->paginate(20),
        ]);
    }

    public function editVacancy(JobVacancy $jobVacancy): View
    {
        return $this->vacancyForm($jobVacancy);
    }

    public function updateVacancy(Request $request, JobVacancy $jobVacancy): RedirectResponse
    {
        $jobVacancy->update($this->validateVacancy($request));

        return redirect()->route('job-vacancies.show', $jobVacancy)->with('success', 'Job vacancy updated.');
    }

    public function destroyVacancy(JobVacancy $jobVacancy): RedirectResponse
    {
        if ($jobVacancy->applications()->exists()) {
            return back()->withErrors([
                'vacancy' => 'A vacancy with applications cannot be deleted. Close it instead.',
            ]);
        }

        $jobVacancy->delete();

        return redirect()->route('job-vacancies.index')->with('success', 'Job vacancy deleted.');
    }

    private function vacancyForm(?JobVacancy $vacancy = null): View
    {
        return view('hr.recruitment.vacancies.form', [
            'vacancy' => $vacancy,
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'designations' => Designation::where('is_active', true)->with('department')->orderBy('name')->get(),
        ]);
    }

    private function validateVacancy(Request $request): array
    {
        $validated = $request->validate([
            'job_title' => ['required', 'string', 'max:255'],
            'designation_id' => [
                'nullable',
                Rule::exists('designations', 'id')->where(fn ($query) => $query->where('department_id', $request->input('department_id'))),
            ],
            'department_id' => ['required', 'exists:departments,id'],
            'number_of_vacancies' => ['required', 'integer', 'min:1', 'max:65535'],
            'employment_type' => ['required', Rule::in(['full-time', 'part-time', 'contract', 'internship'])],
            'job_location' => ['required', 'string', 'max:255'],
            'salary_minimum' => ['required', 'numeric', 'min:0'],
            'salary_maximum' => ['required', 'numeric', 'min:0'],
            'required_experience' => ['required', 'string', 'max:100'],
            'educational_requirements' => ['required', 'string', 'max:5000'],
            'job_description' => ['required', 'string', 'max:50000'],
            'required_skills' => ['required', 'string', 'max:5000'],
            'application_deadline' => ['required', 'date'],
            'status' => ['required', Rule::in(['draft', 'published', 'closed'])],
        ]);

        $salaryMinimum = $validated['salary_minimum'];
        $salaryMaximum = $validated['salary_maximum'];
        if ($salaryMinimum !== null && $salaryMaximum !== null && $salaryMinimum > $salaryMaximum) {
            throw ValidationException::withMessages([
                'salary_maximum' => 'The maximum salary must not be lower than the minimum salary.',
            ]);
        }

        if ($validated['status'] === 'published'
            && $validated['application_deadline'] < now()->toDateString()) {
            throw ValidationException::withMessages([
                'application_deadline' => 'A published vacancy must have a deadline today or later.',
            ]);
        }

        return $validated;
    }

    private function validateInterview(Request $request): array
    {
        return $request->validate([
            'interview_date' => ['required', 'date'],
            'interview_time' => ['required', 'date_format:H:i'],
            'interview_type' => ['required', Rule::in(['online', 'offline'])],
            'meeting_link' => ['nullable', 'required_if:interview_type,online', 'url', 'max:2048'],
            'interview_location' => ['nullable', 'required_if:interview_type,offline', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'result' => ['required', Rule::in(['pending', 'passed', 'failed'])],
        ]);
    }
}
