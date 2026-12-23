@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Job Vacancies</h4>
        @can('recruitment-create')
            <a class="btn btn-primary" href="{{ route('job-vacancies.create') }}">Create Vacancy</a>
        @endcan
    </div>
    <ul class="nav nav-tabs mb-3">
        <li class="nav-item"><a class="nav-link" href="{{ route('job-applications.index') }}">Applications</a></li>
        <li class="nav-item"><a class="nav-link active" href="{{ route('job-vacancies.index') }}">Job Vacancies</a></li>
    </ul>
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead><tr><th>Position</th><th>Department</th><th>Type</th><th>Deadline</th><th>Applications</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    @forelse($vacancies as $vacancy)
                        @php($statusBadge = ['draft' => 'badge-secondary', 'published' => 'badge-success', 'closed' => 'badge-dark'][$vacancy->status] ?? 'badge-secondary')
                        <tr>
                            <td>{{ $vacancy->job_title }}@if($vacancy->designation)<br><small class="text-muted">{{ $vacancy->designation->name }}</small>@endif</td>
                            <td>{{ $vacancy->department->name }}</td>
                            <td>{{ ucfirst(str_replace('-', ' ', $vacancy->employment_type)) }}</td>
                            <td>{{ $vacancy->application_deadline->format('Y-m-d') }} @if($vacancy->status === 'published' && $vacancy->application_deadline->isBefore(today()))<span class="badge badge-warning">Expired</span>@endif</td>
                            <td>{{ $vacancy->applications_count }}</td>
                            <td><span class="badge {{ $statusBadge }}">{{ ucfirst($vacancy->status) }}</span></td>
                            <td>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">Actions</button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        <a class="dropdown-item" href="{{ route('job-vacancies.show', $vacancy) }}">View details</a>
                                        @can('recruitment-edit')<a class="dropdown-item" href="{{ route('job-vacancies.edit', $vacancy) }}">Edit</a>@endcan
                                        @can('recruitment-delete')
                                            <div class="dropdown-divider"></div>
                                            <form method="POST" action="{{ route('job-vacancies.destroy', $vacancy) }}" onsubmit="return confirm('Delete this vacancy? Vacancies with applications cannot be deleted.')">@csrf @method('DELETE')<button class="dropdown-item text-danger" type="submit">Delete</button></form>
                                        @endcan
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center">No vacancies have been created.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $vacancies->links() }}
        </div>
    </div>
@include('layouts.partials.footer')
