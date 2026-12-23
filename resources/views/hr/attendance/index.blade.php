@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="card mb-4"><div class="card-body">
        <h4 class="card-title">Attendance</h4>
        @can('attendance-create')
            <form method="POST" action="{{ route('attendance.sessions.store') }}" class="row" id="attendance-entry-form" data-timezone="{{ config('attendance.timezone') }}">
                @csrf
                <div class="form-group col-md-2"><label>Person</label><select class="form-control" name="person_type" id="attendance-person-type"><option value="employee" @selected(old('person_type', 'employee') === 'employee')>Employee</option><option value="worker" @selected(old('person_type') === 'worker')>Site worker</option></select></div>
                <div class="form-group col-md-3" id="attendance-employees"><label>Employee</label><select class="form-control" name="person_id" id="attendance-employee-id">@foreach($employees as $employee)<option value="{{ $employee->id }}" @selected(old('person_type', 'employee') === 'employee' && old('person_id') == $employee->id)>{{ $employee->employee_code }} — {{ $employee->first_name }} {{ $employee->last_name }}</option>@endforeach</select></div>
                <div class="form-group col-md-3 d-none" id="attendance-workers"><label>Site worker</label><select class="form-control" name="person_id" disabled>@foreach($workers as $worker)<option value="{{ $worker->id }}">{{ $worker->worker_code }} — {{ $worker->name }}</option>@endforeach</select></div>
                <div class="form-group col-md-2"><label>Work date</label><input class="form-control" type="date" name="work_date" value="{{ old('work_date', $attendanceDate) }}" max="{{ $attendanceDate }}" required></div>
                <div class="form-group col-md-3"><label>Attendance entry</label><select class="form-control" name="attendance_mode" id="attendance-mode"><option value="clock_in" @selected(old('attendance_mode', 'clock_in') === 'clock_in')>Start attendance now</option><option value="manual" @selected(old('attendance_mode') === 'manual')>Record completed session</option></select></div>
                <div class="form-group col-md-2"><label>Project (optional for office)</label><select class="form-control" name="project_id"><option value="">Office / select site</option>@foreach($projects as $project)<option value="{{ $project->id }}" @selected(old('project_id') == $project->id)>{{ $project->project_name }}</option>@endforeach</select></div>
                <div class="form-group col-md-2"><label>Property site</label><select class="form-control" name="site_id"><option value="">None</option>@foreach($sites as $site)<option value="{{ $site->id }}" @selected(old('site_id') == $site->id)>{{ $site->project_name }}</option>@endforeach</select></div>
                <div class="col-12 row {{ old('attendance_mode', 'clock_in') === 'clock_in' && old('person_type', 'employee') === 'employee' ? 'd-none' : '' }}" id="manual-session-fields">
                    <div class="form-group col-md-3"><label>Started at</label><input class="form-control" type="datetime-local" name="started_at" value="{{ old('started_at') }}" required></div>
                    <div class="form-group col-md-3"><label>Ended at</label><input class="form-control" type="datetime-local" name="ended_at" value="{{ old('ended_at') }}" required></div>
                    <div class="form-group col-md-3"><label>Break for session (minutes)</label><input class="form-control" type="number" name="break_minutes" value="{{ old('break_minutes', 60) }}" min="0" required></div>
                </div>
                <div class="form-group col-md-4"><label>Remarks</label><input class="form-control" name="remarks" value="{{ old('remarks') }}"></div>
                <div class="form-group col-md-2 d-flex align-items-end"><button class="btn btn-primary" id="attendance-submit" type="submit">{{ old('attendance_mode', 'clock_in') === 'clock_in' && old('person_type', 'employee') === 'employee' ? 'Start Attendance' : 'Record Session' }}</button></div>
            </form>
        @endcan
    </div></div>
    <div class="card"><div class="card-body">
        <form class="form-inline mb-3"><label class="mr-2">Date</label><input class="form-control mr-2" type="date" name="work_date" value="{{ request('work_date') }}"><select class="form-control mr-2" name="status"><option value="">All statuses</option>@foreach(['in_progress','present','half_day','absent'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select><button class="btn btn-outline-primary">Filter</button></form>
        <div class="table-responsive"><table class="table table-striped"><thead><tr><th>Date</th><th>Employee / Worker</th><th>Project sessions</th><th>Status</th><th>Worked</th><th>Overtime</th><th>Flags</th><th>Review</th></tr></thead><tbody>
        @forelse($attendanceDays as $day)
            <tr>
                <td>{{ $day->work_date->format('Y-m-d') }}</td>
                <td>{{ $day->employee ? $day->employee->first_name.' '.$day->employee->last_name : $day->worker?->name.' (contractor)' }}</td>
                <td>
                    @foreach($day->sessions as $session)
                        <div class="mb-2">
                            {{ $session->project?->project_name ?? $session->site?->project_name ?? 'Office' }}: {{ $session->started_at->format('H:i') }}–{{ $session->ended_at?->format('H:i') ?? 'In progress' }}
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
                <td>{{ $day->status === 'in_progress' ? 'In progress' : ucfirst(str_replace('_', ' ', $day->status)) }}</td>
                <td>{{ number_format($day->worked_minutes / 60, 2) }}h</td>
                <td>{{ number_format($day->overtime_minutes / 60, 2) }}h</td>
                <td>@if($day->is_late)<span class="badge badge-warning">Late</span>@endif @if($day->is_early_leave)<span class="badge badge-info">Early leave</span>@endif</td>
                <td>
                    <span class="badge badge-secondary">{{ ucfirst(str_replace('_', ' ', $day->verification_status)) }}</span>
                    @if($day->status !== 'in_progress' && $day->verification_status !== 'verified' && auth()->user()->canany(['attendance-edit', 'attendance-verify-project']))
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
@can('attendance-create')
<script>
    (function () {
        var form = document.getElementById('attendance-entry-form');
        var type = document.getElementById('attendance-person-type');
        var mode = document.getElementById('attendance-mode');
        var clockInMode = mode.querySelector('option[value="clock_in"]');
        var manualFields = document.getElementById('manual-session-fields');
        var date = form.querySelector('[name="work_date"]');
        var timezone = form.dataset.timezone;

        function localDate() {
            var parts = {};
            new Intl.DateTimeFormat('en-US', {
                timeZone: timezone,
                year: 'numeric',
                month: '2-digit',
                day: '2-digit'
            }).formatToParts(new Date()).forEach(function (part) {
                parts[part.type] = part.value;
            });

            return parts.year + '-' + parts.month + '-' + parts.day;
        }

        function updateForm() {
            var employee = type.value === 'employee';
            document.querySelector('#attendance-employees').classList.toggle('d-none', !employee);
            document.querySelector('#attendance-workers').classList.toggle('d-none', employee);
            document.querySelector('#attendance-employees select').disabled = !employee;
            document.querySelector('#attendance-workers select').disabled = employee;
            clockInMode.disabled = !employee;
            if (!employee && mode.value === 'clock_in') {
                mode.value = 'manual';
            }
            var clockingIn = employee && mode.value === 'clock_in';
            manualFields.classList.toggle('d-none', clockingIn);
            manualFields.querySelectorAll('input').forEach(function (input) {
                input.disabled = clockingIn;
            });
            document.getElementById('attendance-submit').textContent = clockingIn ? 'Start Attendance' : 'Record Session';
        }

        type.addEventListener('change', function () {
            if (type.value === 'employee') {
                mode.value = 'clock_in';
                date.value = localDate();
            } else {
                mode.value = 'manual';
            }
            updateForm();
        });
        document.getElementById('attendance-employee-id').addEventListener('change', function () {
            date.value = localDate();
        });
        mode.addEventListener('change', updateForm);
        updateForm();
    })();
</script>
@endcan
@include('layouts.partials.footer')
