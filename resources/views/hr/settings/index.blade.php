@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <h4 class="mb-3">HR Settings</h4>
    <div class="card mb-4"><div class="card-body">
        <h5>Create Effective-Dated Work Schedule</h5>
        <form method="POST" action="{{ route('work-schedules.store') }}" class="row">
            @csrf
            <div class="form-group col-md-3"><label>Name</label><input class="form-control" name="name" required></div>
            <div class="form-group col-md-2"><label>Location</label><select class="form-control" name="location_type"><option value="office">Office</option><option value="site">Construction site</option></select></div>
            <div class="form-group col-md-2"><label>Effective from</label><input class="form-control" type="date" name="effective_from" required></div>
            <div class="form-group col-md-2"><label>Effective until</label><input class="form-control" type="date" name="effective_until"></div>
            <div class="form-group col-md-1"><label>Shift start</label><input class="form-control" type="time" name="shift_starts_at" required></div>
            <div class="form-group col-md-1"><label>Shift end</label><input class="form-control" type="time" name="shift_ends_at" required></div>
            <div class="form-group col-md-1"><label>Break (min)</label><input class="form-control" type="number" name="break_minutes" value="60" min="0" required></div>
            <div class="form-group col-md-2"><label>Standard hours/day</label><input class="form-control" type="number" step="0.25" name="standard_daily_hours" value="8" required></div>
            <div class="form-group col-md-2"><label>Late grace (min)</label><input class="form-control" type="number" name="late_grace_minutes" value="15" min="0" required></div>
            <div class="form-group col-md-2"><label>Early grace (min)</label><input class="form-control" type="number" name="early_grace_minutes" value="15" min="0" required></div>
            <div class="form-group col-md-2"><label>OT threshold (min)</label><input class="form-control" type="number" name="overtime_threshold_minutes" value="0" min="0" required></div>
            <div class="form-group col-md-2"><label>OT round (min; 0=exact)</label><input class="form-control" type="number" name="overtime_rounding_minutes" value="0" min="0" required></div>
            <div class="form-group col-md-2"><label>Regular OT ×</label><input class="form-control" type="number" step="0.01" name="regular_overtime_multiplier" value="2" required></div>
            <div class="form-group col-md-2"><label>Weekly holiday OT ×</label><input class="form-control" type="number" step="0.01" name="weekly_holiday_overtime_multiplier" value="2" required></div>
            <div class="form-group col-md-2"><label>Public holiday OT ×</label><input class="form-control" type="number" step="0.01" name="public_holiday_overtime_multiplier" value="2" required></div>
            <div class="form-group col-12"><label>Working days</label><div class="d-flex flex-wrap">
                @foreach([0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'] as $day => $name)
                    <label class="mr-3"><input type="checkbox" name="days[]" value="{{ $day }}" @checked($day < 5)> {{ $name }}</label>
                @endforeach
            </div></div>
            <div class="col-12"><button class="btn btn-primary">Create Schedule</button></div>
        </form>
    </div></div>
    <div class="card mb-4"><div class="card-body">
        <h5>Existing Schedules</h5>
        @foreach($schedules as $schedule)
            <details class="border rounded p-3 mb-3">
                <summary><strong>{{ $schedule->name }}</strong> — {{ ucfirst($schedule->location_type) }} — {{ $schedule->effective_from->format('Y-m-d') }} to {{ $schedule->effective_until?->format('Y-m-d') ?? 'open' }}</summary>
                <form method="POST" action="{{ route('work-schedules.update', $schedule) }}" class="row mt-3">
                    @csrf @method('PUT')
                    <div class="form-group col-md-3"><label>Name</label><input class="form-control" name="name" value="{{ $schedule->name }}" required></div>
                    <div class="form-group col-md-2"><label>Location</label><select class="form-control" name="location_type"><option value="office" @selected($schedule->location_type === 'office')>Office</option><option value="site" @selected($schedule->location_type === 'site')>Site</option></select></div>
                    <div class="form-group col-md-2"><label>Effective from</label><input class="form-control" type="date" name="effective_from" value="{{ $schedule->effective_from->format('Y-m-d') }}" required></div>
                    <div class="form-group col-md-2"><label>Effective until</label><input class="form-control" type="date" name="effective_until" value="{{ $schedule->effective_until?->format('Y-m-d') }}"></div>
                    <div class="form-group col-md-1"><label>Start</label><input class="form-control" type="time" name="shift_starts_at" value="{{ substr($schedule->shift_starts_at, 0, 5) }}" required></div>
                    <div class="form-group col-md-1"><label>End</label><input class="form-control" type="time" name="shift_ends_at" value="{{ substr($schedule->shift_ends_at, 0, 5) }}" required></div>
                    <div class="form-group col-md-1"><label>Break</label><input class="form-control" type="number" name="break_minutes" value="{{ $schedule->break_minutes }}" required></div>
                    <div class="form-group col-md-2"><label>Hours/day</label><input class="form-control" type="number" step="0.25" name="standard_daily_hours" value="{{ $schedule->standard_daily_hours }}" required></div>
                    <div class="form-group col-md-2"><label>Late grace</label><input class="form-control" type="number" name="late_grace_minutes" value="{{ $schedule->late_grace_minutes }}" required></div>
                    <div class="form-group col-md-2"><label>Early grace</label><input class="form-control" type="number" name="early_grace_minutes" value="{{ $schedule->early_grace_minutes }}" required></div>
                    <div class="form-group col-md-2"><label>OT threshold</label><input class="form-control" type="number" name="overtime_threshold_minutes" value="{{ $schedule->overtime_threshold_minutes }}" required></div>
                    <div class="form-group col-md-2"><label>OT rounding</label><input class="form-control" type="number" name="overtime_rounding_minutes" value="{{ $schedule->overtime_rounding_minutes }}" required></div>
                    <div class="form-group col-md-2"><label>Regular OT ×</label><input class="form-control" type="number" step="0.01" name="regular_overtime_multiplier" value="{{ $schedule->regular_overtime_multiplier }}" required></div>
                    <div class="form-group col-md-2"><label>Weekly holiday OT ×</label><input class="form-control" type="number" step="0.01" name="weekly_holiday_overtime_multiplier" value="{{ $schedule->weekly_holiday_overtime_multiplier }}" required></div>
                    <div class="form-group col-md-2"><label>Public holiday OT ×</label><input class="form-control" type="number" step="0.01" name="public_holiday_overtime_multiplier" value="{{ $schedule->public_holiday_overtime_multiplier }}" required></div>
                    <div class="form-group col-md-2"><label>Status</label><select class="form-control" name="is_active"><option value="1" @selected($schedule->is_active)>Active</option><option value="0" @selected(!$schedule->is_active)>Inactive</option></select></div>
                    <div class="form-group col-12"><label>Working days</label><div class="d-flex flex-wrap">
                        @foreach([0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'] as $day => $name)
                            <label class="mr-3"><input type="checkbox" name="days[]" value="{{ $day }}" @checked((bool) $schedule->days->firstWhere('weekday', $day)?->is_working)> {{ $name }}</label>
                        @endforeach
                    </div></div>
                    <div class="col-12"><button class="btn btn-success">Save Schedule</button></div>
                </form>
            </details>
        @endforeach
        {{ $schedules->links() }}
    </div></div>
    <div class="card mb-4"><div class="card-body">
        <h5>Assign a Schedule to an Employee or Contractor</h5>
        <form method="POST" action="{{ route('employee-schedule-assignments.store') }}" class="row" id="schedule-assignment-form">
            @csrf
            <div class="form-group col-md-2"><label>Person</label><select class="form-control" id="schedule-person-type" name="person_type"><option value="employee">Employee</option><option value="worker">Site worker</option></select></div>
            <div class="form-group col-md-3" id="schedule-employee"><label>Employee</label><select class="form-control" name="person_id">@foreach($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->employee_code }} — {{ $employee->first_name }} {{ $employee->last_name }}</option>@endforeach</select></div>
            <div class="form-group col-md-3 d-none" id="schedule-worker"><label>Site worker</label><select class="form-control" name="person_id" disabled>@foreach($workers as $worker)<option value="{{ $worker->id }}">{{ $worker->worker_code }} — {{ $worker->name }}</option>@endforeach</select></div>
            <div class="form-group col-md-3"><label>Schedule</label><select class="form-control" name="work_schedule_id" required>@foreach($schedules as $schedule)<option value="{{ $schedule->id }}">{{ $schedule->name }} ({{ ucfirst($schedule->location_type) }})</option>@endforeach</select></div>
            <div class="form-group col-md-2"><label>Starts</label><input class="form-control" type="date" name="starts_on" required></div>
            <div class="form-group col-md-2"><label>Ends</label><input class="form-control" type="date" name="ends_on"></div>
            <div class="form-group col-12"><button class="btn btn-primary">Assign Schedule</button></div>
        </form>
        <h6 class="mt-4">Current and Previous Assignments</h6>
        <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Person</th><th>Schedule</th><th>Period</th></tr></thead><tbody>
            @foreach($employeeAssignments as $assignment)<tr><td>{{ $assignment->employee->first_name }} {{ $assignment->employee->last_name }}</td><td>{{ $assignment->schedule->name }}</td><td>{{ $assignment->starts_on->format('Y-m-d') }} – {{ $assignment->ends_on?->format('Y-m-d') ?? 'Current' }}</td></tr>@endforeach
            @foreach($workerAssignments as $assignment)<tr><td>{{ $assignment->worker->name }} (contractor)</td><td>{{ $assignment->schedule->name }}</td><td>{{ $assignment->starts_on->format('Y-m-d') }} – {{ $assignment->ends_on?->format('Y-m-d') ?? 'Current' }}</td></tr>@endforeach
        </tbody></table></div>
    </div></div>
    <div class="card mb-4"><div class="card-body">
        <h5>Public Holidays</h5>
        <form method="POST" action="{{ route('company-holidays.store') }}" class="form-inline mb-3">@csrf<input class="form-control mr-2" type="date" name="holiday_date" required><input class="form-control mr-2" name="name" placeholder="Holiday name" required><button class="btn btn-primary">Add Holiday</button></form>
        <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Date</th><th>Name</th><th></th></tr></thead><tbody>@forelse($holidays as $holiday)<tr><td>{{ $holiday->holiday_date }}</td><td>{{ $holiday->name }}</td><td><form method="POST" action="{{ route('company-holidays.destroy', $holiday->id) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">Remove</button></form></td></tr>@empty<tr><td colspan="3">No holidays configured.</td></tr>@endforelse</tbody></table></div>{{ $holidays->links() }}
    </div></div>
    <div class="card"><div class="card-body">
        <h5>Leave Policies</h5>
        <form method="POST" action="{{ route('leave-types.store') }}" class="row">
            @csrf
            <div class="form-group col-md-3"><label>Type</label><input class="form-control" name="name" required></div>
            <div class="form-group col-md-2"><label>Code</label><input class="form-control" name="code" required></div>
            <div class="form-group col-md-2"><label>Annual quota (days)</label><input class="form-control" type="number" step="0.5" min="0" name="annual_quota_days" required></div>
            <div class="form-group col-md-2"><label>Carry forward</label><select class="form-control" name="carry_forward_enabled"><option value="0">No</option><option value="1">Yes</option></select></div>
            <div class="form-group col-md-1"><label>Max carry</label><input class="form-control" type="number" step="0.5" min="0" name="max_carry_forward_days"></div>
            <div class="form-group col-md-1"><label>Negative</label><select class="form-control" name="allow_negative_balance"><option value="0">No</option><option value="1">Yes</option></select></div>
            <div class="form-group col-md-1 d-flex align-items-end"><button class="btn btn-primary">Add</button></div>
        </form>
        <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Name / Code</th><th>Annual quota</th><th>Carry forward</th><th>Negative balance</th><th>Active</th><th></th></tr></thead><tbody>
            @forelse($leaveTypes as $leaveType)
                <tr>
                    <td><input form="leave-type-update-{{ $leaveType->id }}" class="form-control mb-1" name="name" value="{{ $leaveType->name }}" required><input form="leave-type-update-{{ $leaveType->id }}" class="form-control" name="code" value="{{ $leaveType->code }}" required></td>
                    <td><input form="leave-type-update-{{ $leaveType->id }}" class="form-control" type="number" step="0.5" min="0" name="annual_quota_days" value="{{ $leaveType->annual_quota_days }}" required></td>
                    <td><select form="leave-type-update-{{ $leaveType->id }}" class="form-control mb-1" name="carry_forward_enabled"><option value="0" @selected(!$leaveType->carry_forward_enabled)>No</option><option value="1" @selected($leaveType->carry_forward_enabled)>Yes</option></select><input form="leave-type-update-{{ $leaveType->id }}" class="form-control" type="number" step="0.5" min="0" name="max_carry_forward_days" value="{{ $leaveType->max_carry_forward_days }}" placeholder="Max"></td>
                    <td><select form="leave-type-update-{{ $leaveType->id }}" class="form-control" name="allow_negative_balance"><option value="0" @selected(!$leaveType->allow_negative_balance)>No</option><option value="1" @selected($leaveType->allow_negative_balance)>Yes</option></select></td>
                    <td><select form="leave-type-update-{{ $leaveType->id }}" class="form-control" name="is_active"><option value="1" @selected($leaveType->is_active)>Yes</option><option value="0" @selected(!$leaveType->is_active)>No</option></select></td>
                    <td><form id="leave-type-update-{{ $leaveType->id }}" method="POST" action="{{ route('leave-types.update', $leaveType) }}">@csrf @method('PUT')<button class="btn btn-sm btn-success">Save</button></form></td>
                </tr>
            @empty
                <tr><td colspan="6">No leave types configured.</td></tr>
            @endforelse
        </tbody></table></div>
    </div></div>
</div>
<script>
    (function () {
        var type = document.getElementById('schedule-person-type');
        function toggle() {
            var employee = type.value === 'employee';
            document.querySelector('#schedule-employee').classList.toggle('d-none', !employee);
            document.querySelector('#schedule-worker').classList.toggle('d-none', employee);
            document.querySelector('#schedule-employee select').disabled = !employee;
            document.querySelector('#schedule-worker select').disabled = employee;
        }
        type.addEventListener('change', toggle);
        toggle();
    })();
</script>
@include('layouts.partials.footer')
