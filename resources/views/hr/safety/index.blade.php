@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="card mb-4"><div class="card-body">
        <h4 class="card-title">Safety Training Records</h4>
        <form method="POST" action="{{ route('safety-training-records.store') }}" class="row" id="safety-form">
            @csrf
            <div class="form-group col-md-2"><label>Person type</label><select class="form-control" name="person_type" id="safety-person-type"><option value="employee">Employee</option><option value="worker">Site worker / contractor</option></select></div>
            <div class="form-group col-md-3" id="safety-employees"><label>Employee</label><select class="form-control" name="person_id">@foreach($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->employee_code }} — {{ $employee->first_name }} {{ $employee->last_name }}</option>@endforeach</select></div>
            <div class="form-group col-md-3 d-none" id="safety-workers"><label>Site worker</label><select class="form-control" name="person_id" disabled>@foreach($workers as $worker)<option value="{{ $worker->id }}">{{ $worker->worker_code }} — {{ $worker->name }} ({{ $worker->contractor_name }})</option>@endforeach</select></div>
            <div class="form-group col-md-3"><label>Training</label><input class="form-control" name="training_title" required></div>
            <div class="form-group col-md-2"><label>Trained on</label><input class="form-control" type="date" name="trained_on" required></div>
            <div class="form-group col-md-2"><label>Expires</label><input class="form-control" type="date" name="expires_on"></div>
            <div class="form-group col-md-2"><label>Provider</label><input class="form-control" name="provider"></div>
            <div class="form-group col-md-2"><label>Result</label><select class="form-control" name="result"><option value="completed">Completed</option><option value="passed">Passed</option><option value="failed">Failed</option></select></div>
            <div class="form-group col-md-3"><label>Remarks</label><input class="form-control" name="remarks"></div>
            <div class="form-group col-md-2 d-flex align-items-end"><button class="btn btn-primary">Record Training</button></div>
        </form>
    </div></div>
    <div class="card"><div class="card-body"><div class="table-responsive"><table class="table table-striped"><thead><tr><th>Person</th><th>Safety training</th><th>Date</th><th>Expiry</th><th>Result</th><th>Provider</th></tr></thead><tbody>
        @forelse($records as $record)
            <tr><td>{{ $record->employee ? $record->employee->first_name.' '.$record->employee->last_name : $record->worker?->name.' (contractor)' }}</td><td>{{ $record->training_title }}</td><td>{{ $record->trained_on->format('Y-m-d') }}</td><td>{{ $record->expires_on?->format('Y-m-d') ?? '—' }}</td><td>{{ ucfirst($record->result) }}</td><td>{{ $record->provider }}</td></tr>
        @empty
            <tr><td colspan="6" class="text-center">No safety training records.</td></tr>
        @endforelse
    </tbody></table></div>{{ $records->links() }}</div></div>
</div>
<script>
    (function () {
        var type = document.getElementById('safety-person-type');
        function toggle() {
            var employee = type.value === 'employee';
            document.querySelector('#safety-employees').classList.toggle('d-none', !employee);
            document.querySelector('#safety-workers').classList.toggle('d-none', employee);
            document.querySelector('#safety-employees select').disabled = !employee;
            document.querySelector('#safety-workers select').disabled = employee;
        }
        type.addEventListener('change', toggle);
        toggle();
    })();
</script>
@include('layouts.partials.footer')
