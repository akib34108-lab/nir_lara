@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="card mb-4"><div class="card-body">
        <h4 class="card-title">Training Programs</h4>
        <form method="POST" action="{{ route('trainings.store') }}" class="row">
            @csrf
            <div class="form-group col-md-3"><label>Title</label><input class="form-control" name="title" required></div>
            <div class="form-group col-md-2"><label>Provider</label><input class="form-control" name="provider"></div>
            <div class="form-group col-md-2"><label>Category</label><input class="form-control" name="category"></div>
            <div class="form-group col-md-2"><label>Starts</label><input class="form-control" type="date" name="starts_on" required></div>
            <div class="form-group col-md-2"><label>Ends</label><input class="form-control" type="date" name="ends_on"></div>
            <div class="form-group col-md-1"><label>Mandatory</label><select class="form-control" name="mandatory"><option value="0">No</option><option value="1">Yes</option></select></div>
            <div class="form-group col-md-10"><label>Description</label><input class="form-control" name="description"></div>
            <div class="form-group col-md-2 d-flex align-items-end"><button class="btn btn-primary">Create Training</button></div>
        </form>
    </div></div>
    @foreach($trainings as $training)
        <div class="card mb-3"><div class="card-body">
            <h5>{{ $training->title }} <small class="text-muted">{{ $training->starts_on->format('Y-m-d') }} – {{ $training->ends_on?->format('Y-m-d') ?? '—' }}</small></h5>
            <p>{{ $training->provider }} {{ $training->category ? '· '.$training->category : '' }} {{ $training->mandatory ? '· Mandatory' : '' }}</p>
            <form method="POST" action="{{ route('trainings.participants.store', $training) }}" class="form-inline mb-3 training-participant-form">
                @csrf
                <select class="form-control mr-2 participant-type" name="person_type"><option value="employee">Employee</option><option value="worker">Site worker</option></select>
                <select class="form-control mr-2 participant-employees" name="person_id">@foreach($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->employee_code }} — {{ $employee->first_name }} {{ $employee->last_name }}</option>@endforeach</select>
                <select class="form-control mr-2 participant-workers d-none" name="person_id" disabled>@foreach($workers as $worker)<option value="{{ $worker->id }}">{{ $worker->worker_code }} — {{ $worker->name }}</option>@endforeach</select>
                <select class="form-control mr-2" name="status">@foreach(['scheduled','completed','failed','cancelled'] as $status)<option value="{{ $status }}">{{ ucfirst($status) }}</option>@endforeach</select>
                <input class="form-control mr-2" type="date" name="completed_on" aria-label="Completed on">
                <input class="form-control mr-2" type="date" name="certificate_expires_on" aria-label="Certificate expires">
                <input class="form-control mr-2" name="remarks" placeholder="Remarks">
                <button class="btn btn-sm btn-outline-primary">Save participant</button>
            </form>
            <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Participant</th><th>Status</th><th>Completed</th><th>Certificate expiry</th><th>Remarks</th></tr></thead><tbody>
                @forelse($training->records as $record)<tr><td>{{ $record->employee?->first_name.' '.$record->employee?->last_name ?? $record->worker?->name.' (contractor)' }}</td><td>{{ ucfirst($record->status) }}</td><td>{{ $record->completed_on?->format('Y-m-d') ?? '—' }}</td><td>{{ $record->certificate_expires_on?->format('Y-m-d') ?? '—' }}</td><td>{{ $record->remarks }}</td></tr>@empty<tr><td colspan="5">No participants recorded.</td></tr>@endforelse
            </tbody></table></div>
        </div></div>
    @endforeach
    {{ $trainings->links() }}
</div>
<script>
    document.querySelectorAll('.training-participant-form').forEach(function (form) {
        var type = form.querySelector('.participant-type');
        var employees = form.querySelector('.participant-employees');
        var workers = form.querySelector('.participant-workers');
        function toggle() {
            var employee = type.value === 'employee';
            employees.disabled = !employee;
            workers.disabled = employee;
            employees.classList.toggle('d-none', !employee);
            workers.classList.toggle('d-none', employee);
        }
        type.addEventListener('change', toggle);
        toggle();
    });
</script>
@include('layouts.partials.footer')
