@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="card mb-4"><div class="card-body">
        <h4 class="card-title">Recruitment and Job Applications</h4>
        <form method="POST" action="{{ route('job-applications.store') }}" enctype="multipart/form-data" class="row">
            @csrf
            <div class="form-group col-md-3"><label>Applicant</label><input class="form-control" name="applicant_name" required></div>
            <div class="form-group col-md-3"><label>Position</label><input class="form-control" name="position_applied_for" required></div>
            <div class="form-group col-md-2"><label>Email</label><input class="form-control" type="email" name="email" required></div>
            <div class="form-group col-md-2"><label>Phone</label><input class="form-control" name="phone" required></div>
            <div class="form-group col-md-2"><label>CV (PDF/DOC)</label><input class="form-control" type="file" name="cv" accept=".pdf,.doc,.docx"></div>
            <div class="form-group col-md-10"><label>Notes</label><input class="form-control" name="notes"></div>
            <div class="form-group col-md-2 d-flex align-items-end"><button class="btn btn-primary">Add Application</button></div>
        </form>
    </div></div>
    <div class="card"><div class="card-body"><div class="table-responsive"><table class="table table-striped"><thead><tr><th>Applicant</th><th>Position</th><th>Contact</th><th>Status</th><th>Employee link</th><th>Actions</th></tr></thead><tbody>
        @forelse($applications as $application)
            <tr><td>{{ $application->applicant_name }}</td><td>{{ $application->position_applied_for }}</td><td>{{ $application->email }}<br>{{ $application->phone }}</td><td>
                <form method="POST" action="{{ route('job-applications.update', $application) }}">@csrf @method('PUT')
                    <select class="form-control form-control-sm mb-1" name="status">@foreach(['applied','screening','interview','offered','hired','rejected'] as $status)<option value="{{ $status }}" @selected($application->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select>
                    <select class="form-control form-control-sm mb-1" name="employee_id"><option value="">Not linked</option>@foreach($employees as $employee)<option value="{{ $employee->id }}" @selected($application->employee_id === $employee->id)>{{ $employee->employee_code }} — {{ $employee->first_name }} {{ $employee->last_name }}</option>@endforeach</select>
                    <input type="hidden" name="notes" value="{{ $application->notes }}">
                    <button class="btn btn-sm btn-success">Update</button>
                </form>
            </td><td>{{ $application->employee?->employee_code ?? '—' }}</td><td>
                @if($application->cv_storage_path)<a class="btn btn-sm btn-info" href="{{ route('job-applications.cv', $application) }}">CV</a>@endif
                <form method="POST" action="{{ route('job-applications.destroy', $application) }}" class="d-inline" onsubmit="return confirm('Delete this application?')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">Delete</button></form>
            </td></tr>
        @empty
            <tr><td colspan="6" class="text-center">No applications found.</td></tr>
        @endforelse
    </tbody></table></div>{{ $applications->links() }}</div></div>
</div>
@include('layouts.partials.footer')
