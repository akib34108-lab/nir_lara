@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="card mb-4"><div class="card-body">
        <h4 class="card-title">Attendance</h4>
        @can('attendance-create')
            <form method="POST" action="{{ route('attendance.sessions.store') }}" class="row">
                @csrf
                <div class="form-group col-md-2"><label>Person</label><select class="form-control" name="person_type" id="attendance-person-type"><option value="employee">Employee</option><option value="worker">Site worker</option></select></div>
                <div class="form-group col-md-3" id="attendance-employees"><label>Employee</label><select class="form-control" name="person_id">@foreach($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->employee_code }} — {{ $employee->first_name }} {{ $employee->last_name }}</option>@endforeach</select></div>
                <div class="form-group col-md-3 d-none" id="attendance-workers"><label>Site worker</label><select class="form-control" name="person_id" disabled>@foreach($workers as $worker)<option value="{{ $worker->id }}">{{ $worker->worker_code }} — {{ $worker->name }}</option>@endforeach</select></div>
                <div class="form-group col-md-2"><label>Work date</label><input class="form-control" type="date" name="work_date" max="{{ now()->toDateString() }}" required></div>
                <div class="form-group col-md-2"><label>Project (optional for office)</label><select class="form-control" name="project_id"><option value="">Office / select site</option>@foreach($projects as $project)<option value="{{ $project->id }}">{{ $project->project_name }}</option>@endforeach</select></div>
                <div class="form-group col-md-2"><label>Property site</label><select class="form-control" name="site_id"><option value="">None</option>@foreach($sites as $site)<option value="{{ $site->id }}">{{ $site->project_name }}</option>@endforeach</select></div>
                <div class="form-group col-md-2"><label>Started at</label><input class="form-control" type="datetime-local" name="started_at" required></div>
                <div class="form-group col-md-2"><label>Ended at</label><input class="form-control" type="datetime-local" name="ended_at" required></div>
                <div class="form-group col-md-2"><label>Break for session (minutes)</label><input class="form-control" type="number" name="break_minutes" value="60" min="0" required></div>
                <div class="form-group col-md-4"><label>Remarks</label><input class="form-control" name="remarks"></div>
                <div class="form-group col-md-2 d-flex align-items-end"><button class="btn btn-primary">Record Session</button></div>
            </form>
        @endcan
    </div></div>
    <div class="card"><div class="card-body">
        <form class="form-inline mb-3"><label class="mr-2">Date</label><input class="form-control mr-2" type="date" name="work_date" value="{{ request('work_date') }}"><select class="form-control mr-2" name="status"><option value="">All statuses</option>@foreach(['present','half_day','absent'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select><button class="btn btn-outline-primary">Filter</button></form>
        <div class="table-responsive"><table class="table table-striped"><thead><tr><th>Date</th><th>Employee / Worker</th><th>Project sessions</th><th>Status</th><th>Worked</th><th>Overtime</th><th>Flags</th><th>Review</th></tr></thead><tbody>
        @forelse($attendanceDays as $day)
            <tr>
                <td>{{ $day->work_date->format('Y-m-d') }}</td>
                <td>{{ $day->employee ? $day->employee->first_name.' '.$day->employee->last_name : $day->worker?->name.' (contractor)' }}</td>
                <td>
                    @foreach($day->sessions as $session)
                        <div class="mb-2">
                            {{ $session->project?->project_name ?? $session->site?->project_name ?? 'Office' }}: {{ $session->started_at->format('H:i') }}–{{ $session->ended_at->format('H:i') }}
                            @can('attendance-correct')
                                @if($day->verification_status !== 'verified')
                                    <form method="POST" action="{{ route('attendance.sessions.destroy', $session) }}" class="mt-1">
                                        @csrf
                                        @method('DELETE')
                                        <input class="form-control form-control-sm mb-1" name="reason" placeholder="Reason for removing this session" required>
                                        <button class="btn btn-sm btn-outline-danger">Remove session</button>
                                    </form>
                                @endif
                            @endcan
                        </div>
                    @endforeach
                    @can('attendance-correct')
                        @if($day->corrections->isNotEmpty())
                            <details><summary>Correction history ({{ $day->corrections->count() }})</summary>
                                @foreach($day->corrections as $correction)
                                    <div class="small mt-1">{{ $correction->created_at->format('Y-m-d H:i') }} — {{ $correction->actor?->name ?? 'Former user' }} — {{ str_replace('_', ' ', $correction->action) }}: {{ $correction->reason }}</div>
                                @endforeach
                            </details>
                        @endif
                    @endcan
                </td>
                <td>{{ ucfirst(str_replace('_', ' ', $day->status)) }}</td>
                <td>{{ number_format($day->worked_minutes / 60, 2) }}h</td>
                <td>{{ number_format($day->overtime_minutes / 60, 2) }}h</td>
                <td>@if($day->is_late)<span class="badge badge-warning">Late</span>@endif @if($day->is_early_leave)<span class="badge badge-info">Early leave</span>@endif</td>
                <td>
                    <span class="badge badge-secondary">{{ ucfirst(str_replace('_', ' ', $day->verification_status)) }}</span>
                    @if($day->verification_status !== 'verified' && auth()->user()->canany(['attendance-edit', 'attendance-verify-project']))
                        <form method="POST" action="{{ route('attendance.verify', $day) }}" class="mt-1">@csrf<input type="hidden" name="decision" value="approved"><button class="btn btn-sm btn-success">Verify</button></form>
                        @can('attendance-edit')
                            <form method="POST" action="{{ route('attendance.verify', $day) }}" class="mt-1">@csrf<input type="hidden" name="decision" value="rejected"><input class="form-control form-control-sm mb-1" name="remarks" placeholder="Correction reason"><button class="btn btn-sm btn-danger">Reject</button></form>
                        @endcan
                    @endif
                    @can('attendance-correct')
                        @if($day->verification_status === 'verified')
                            <form method="POST" action="{{ route('attendance.reopen', $day) }}" class="mt-1">
                                @csrf
                                <input class="form-control form-control-sm mb-1" name="reason" placeholder="Reason for reopening" required>
                                <button class="btn btn-sm btn-outline-warning">Reopen for correction</button>
                            </form>
                        @endif
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center">No attendance records for this filter.</td></tr>
        @endforelse
        </tbody></table></div>{{ $attendanceDays->links() }}
    </div></div>
</div>
@can('attendance-create')
<script>
    (function () {
        var type = document.getElementById('attendance-person-type');
        function toggle() {
            var employee = type.value === 'employee';
            document.querySelector('#attendance-employees').classList.toggle('d-none', !employee);
            document.querySelector('#attendance-workers').classList.toggle('d-none', employee);
            document.querySelector('#attendance-employees select').disabled = !employee;
            document.querySelector('#attendance-workers select').disabled = employee;
        }
        type.addEventListener('change', toggle);
        toggle();
    })();
</script>
@endcan
@include('layouts.partials.footer')
