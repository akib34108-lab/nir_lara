@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h4 class="card-title">{{ $vacancy->job_title }}</h4>
                    <p class="text-muted mb-2">{{ $vacancy->department->name }}@if($vacancy->designation) · {{ $vacancy->designation->name }}@endif</p>
                    <span class="badge {{ $vacancy->status === 'published' ? 'badge-success' : ($vacancy->status === 'closed' ? 'badge-dark' : 'badge-secondary') }}">{{ ucfirst($vacancy->status) }}</span>
                </div>
                <div>
                    @can('recruitment-edit')<a class="btn btn-primary" href="{{ route('job-vacancies.edit', $vacancy) }}">Edit Vacancy</a>@endcan
                    <a class="btn btn-light" href="{{ route('job-vacancies.index') }}">Back</a>
                </div>
            </div>
            <hr>
            <div class="row">
                <div class="col-md-4"><strong>Openings:</strong> {{ $vacancy->number_of_vacancies }}</div>
                <div class="col-md-4"><strong>Employment type:</strong> {{ ucfirst(str_replace('-', ' ', $vacancy->employment_type)) }}</div>
                <div class="col-md-4"><strong>Location:</strong> {{ $vacancy->job_location }}</div>
                <div class="col-md-4 mt-2"><strong>Salary range:</strong> {{ $vacancy->salary_minimum ?? 'Not specified' }} – {{ $vacancy->salary_maximum ?? 'Not specified' }}</div>
                <div class="col-md-4 mt-2"><strong>Experience:</strong> {{ $vacancy->required_experience ?: 'Not specified' }}</div>
                <div class="col-md-4 mt-2"><strong>Deadline:</strong> {{ $vacancy->application_deadline->format('Y-m-d') }}</div>
                <div class="col-md-6 mt-3"><strong>Education</strong><p>{{ $vacancy->educational_requirements ?: 'Not specified' }}</p></div>
                <div class="col-md-6 mt-3"><strong>Required Skills</strong><p>{{ $vacancy->required_skills ?: 'Not specified' }}</p></div>
                <div class="col-12 mt-2"><strong>Job Description</strong><p class="mb-0">{!! nl2br(e($vacancy->job_description)) !!}</p></div>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <h5 class="card-title">Applications ({{ $applications->total() }})</h5>
            <div class="table-responsive"><table class="table table-striped">
                <thead><tr><th>Applicant</th><th>Email</th><th>Applied</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @forelse($applications as $application)
                    <tr><td>{{ $application->applicant_name }}</td><td>{{ $application->email }}</td><td>{{ $application->applied_at?->format('Y-m-d') ?? $application->created_at->format('Y-m-d') }}</td><td>{{ ucfirst($application->status) }}</td><td><a class="btn btn-sm btn-outline-primary" href="{{ route('job-applications.show', $application) }}">View</a></td></tr>
                @empty
                    <tr><td colspan="5" class="text-center">No applications for this vacancy.</td></tr>
                @endforelse
                </tbody>
            </table></div>
            {{ $applications->links() }}
        </div>
    </div>
@include('layouts.partials.footer')
