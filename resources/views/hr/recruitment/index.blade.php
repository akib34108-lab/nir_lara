@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Recruitment and Job Applications</h4>
        <a class="btn btn-outline-primary" href="{{ route('job-vacancies.index') }}">Manage Job Vacancies</a>
    </div>
    <ul class="nav nav-tabs mb-3">
        <li class="nav-item"><a class="nav-link active" href="{{ route('job-applications.index') }}">Applications</a></li>
        <li class="nav-item"><a class="nav-link" href="{{ route('job-vacancies.index') }}">Job Vacancies</a></li>
    </ul>

    <div class="row">
        @foreach([
            'Published Vacancies' => $publishedVacancyCount,
            'Total Applications' => $totalApplicationCount,
            'Applied' => $applicationStats->get('applied', 0),
            'Screening' => $applicationStats->get('screening', 0),
            'Interview' => $applicationStats->get('interview', 0),
            'Offered' => $applicationStats->get('offered', 0),
            'Hired' => $applicationStats->get('hired', 0),
            'Rejected' => $applicationStats->get('rejected', 0),
        ] as $label => $count)
            <div class="col-6 col-md-3 col-xl-3 mb-3">
                <div class="card h-100"><div class="card-body py-3"><div class="text-muted small">{{ $label }}</div><strong class="h4">{{ $count }}</strong></div></div>
            </div>
        @endforeach
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title">Record Application</h5>
            <form method="POST" action="{{ route('job-applications.store') }}" enctype="multipart/form-data" class="row">
                @csrf
                <div class="form-group col-md-4">
                    <label for="job-vacancy-id">Job Vacancy</label>
                    <select class="form-control" id="job-vacancy-id" name="job_vacancy_id" required>
                        <option value="">Select published vacancy</option>
                        @foreach($openVacancies as $vacancy)
                            <option value="{{ $vacancy->id }}" @selected(old('job_vacancy_id') == $vacancy->id)>{{ $vacancy->job_title }} — {{ $vacancy->department->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-4"><label>Applicant Name</label><input class="form-control" name="applicant_name" value="{{ old('applicant_name') }}" maxlength="255" required></div>
                <div class="form-group col-md-4"><label>Email</label><input class="form-control" type="email" name="email" value="{{ old('email') }}" required></div>
                <div class="form-group col-md-4"><label>Phone</label><input class="form-control" name="phone" value="{{ old('phone') }}" maxlength="50" required></div>
                <div class="form-group col-md-8"><label>Address</label><input class="form-control" name="address" value="{{ old('address') }}"></div>
                <div class="form-group col-md-6"><label>Educational Qualification</label><textarea class="form-control" name="educational_qualification" rows="2">{{ old('educational_qualification') }}</textarea></div>
                <div class="form-group col-md-2"><label>Experience (years)</label><input class="form-control" type="number" min="0" max="80" step="0.01" name="years_of_experience" value="{{ old('years_of_experience') }}"></div>
                <div class="form-group col-md-4"><label>CV (PDF/DOC, max 10MB)</label><input class="form-control" type="file" name="cv" accept=".pdf,.doc,.docx"></div>
                <div class="form-group col-md-6"><label>Cover Letter</label><textarea class="form-control" name="cover_letter" rows="3">{{ old('cover_letter') }}</textarea></div>
                <div class="form-group col-md-6"><label>Internal HR Notes</label><textarea class="form-control" name="notes" rows="3">{{ old('notes') }}</textarea></div>
                <div class="col-12"><button class="btn btn-primary">Add Application</button></div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h5 class="card-title">Applications</h5>
            <form method="GET" action="{{ route('job-applications.index') }}" class="form-row mb-3">
                <div class="form-group col-md-3"><label class="sr-only" for="search-applications">Search</label><input id="search-applications" class="form-control" name="search" value="{{ request('search') }}" placeholder="Name, email or phone"></div>
                <div class="form-group col-md-3">
                    <label class="sr-only" for="filter-vacancy">Job Position</label>
                    <select class="form-control" id="filter-vacancy" name="vacancy_id"><option value="">All positions</option>@foreach($vacancies as $vacancy)<option value="{{ $vacancy->id }}" @selected(request('vacancy_id') == $vacancy->id)>{{ $vacancy->job_title }}</option>@endforeach</select>
                </div>
                <div class="form-group col-md-2"><label class="sr-only" for="filter-department">Department</label><select class="form-control" id="filter-department" name="department_id"><option value="">All departments</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected(request('department_id') == $department->id)>{{ $department->name }}</option>@endforeach</select></div>
                <div class="form-group col-md-2"><label class="sr-only" for="filter-status">Status</label><select class="form-control" id="filter-status" name="status"><option value="">All statuses</option>@foreach(['applied','screening','interview','offered','hired','rejected'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
                <div class="form-group col-md-2"><label class="sr-only" for="applied-from">Applied from</label><input id="applied-from" class="form-control" type="date" name="applied_from" value="{{ request('applied_from') }}" aria-label="Applied from"></div>
                <div class="form-group col-md-2"><label class="sr-only" for="applied-until">Applied until</label><input id="applied-until" class="form-control" type="date" name="applied_until" value="{{ request('applied_until') }}" aria-label="Applied until"></div>
                <div class="form-group col-md-2"><button class="btn btn-primary">Filter</button> <a class="btn btn-light" href="{{ route('job-applications.index') }}">Clear</a></div>
            </form>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead><tr><th>Applicant</th><th>Job Vacancy</th><th>Contact</th><th>Applied</th><th>Status</th><th>Employee</th><th>Actions</th></tr></thead>
                    <tbody>
                    @forelse($applications as $application)
                        @php($statusBadge = ['applied' => 'badge-secondary', 'screening' => 'badge-info', 'interview' => 'badge-primary', 'offered' => 'badge-warning', 'hired' => 'badge-success', 'rejected' => 'badge-danger'][$application->status] ?? 'badge-secondary')
                        <tr>
                            <td>{{ $application->applicant_name }}</td>
                            <td>{{ $application->vacancy?->job_title ?? $application->position_applied_for }}<br><small class="text-muted">{{ $application->vacancy?->department?->name ?? 'Legacy application' }}</small></td>
                            <td>{{ $application->email }}<br>{{ $application->phone }}</td>
                            <td>{{ $application->applied_at?->format('Y-m-d') ?? $application->created_at->format('Y-m-d') }}</td>
                            <td><span class="badge {{ $statusBadge }}">{{ ucfirst($application->status) }}</span></td>
                            <td>{{ $application->employee?->employee_code ?? '—' }}</td>
                            <td>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">Actions</button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        <a class="dropdown-item" href="{{ route('job-applications.show', $application) }}">View details</a>
                                        @if($application->cv_storage_path)<a class="dropdown-item" href="{{ route('job-applications.cv', $application) }}">Download CV</a>@endif
                                        <div class="dropdown-divider"></div>
                                        <form method="POST" action="{{ route('job-applications.destroy', $application) }}" onsubmit="return confirm('Delete this application?')">@csrf @method('DELETE')<button class="dropdown-item text-danger" type="submit">Delete</button></form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center">No applications found.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $applications->links() }}
        </div>
    </div>
@include('layouts.partials.footer')
