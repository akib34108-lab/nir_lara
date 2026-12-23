@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="card"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="card-title mb-0">Create Effective-Dated Work Schedule</h4>
            <a class="btn btn-light" href="{{ route('work-schedules.index') }}">Back</a>
        </div>
        @php($workingDays = array_map('intval', old('days', [0, 1, 2, 3, 4])))
        <form method="POST" action="{{ route('work-schedules.store') }}" class="row">
            @csrf
            <div class="form-group col-md-4">
                <label>Name</label>
                <input class="form-control" name="name" value="{{ old('name') }}" required>
            </div>
            <div class="form-group col-md-4">
                <label>Location</label>
                <select class="form-control" name="location_type" required>
                    <option value="office" @selected(old('location_type', 'office') === 'office')>Office</option>
                    <option value="site" @selected(old('location_type') === 'site')>Construction site</option>
                </select>
            </div>
            <div class="form-group col-md-4">
                <label>Effective from</label>
                <input class="form-control" type="date" name="effective_from" value="{{ old('effective_from') }}" required>
            </div>
            <div class="form-group col-md-4">
                <label>Effective until</label>
                <input class="form-control" type="date" name="effective_until" value="{{ old('effective_until') }}">
            </div>
            <div class="form-group col-md-4">
                <label>Shift start</label>
                <input class="form-control" type="time" name="shift_starts_at" value="{{ old('shift_starts_at') }}" required>
            </div>
            <div class="form-group col-md-4">
                <label>Shift end</label>
                <input class="form-control" type="time" name="shift_ends_at" value="{{ old('shift_ends_at') }}" required>
            </div>
            <div class="form-group col-md-4">
                <label>Break (minutes)</label>
                <input class="form-control" type="number" name="break_minutes" value="{{ old('break_minutes', 60) }}" min="0" max="480" required>
            </div>
            <div class="form-group col-md-4">
                <label>Standard hours per day</label>
                <input class="form-control" type="number" step="0.25" name="standard_daily_hours" value="{{ old('standard_daily_hours', 8) }}" min="0.25" max="24" required>
            </div>
            <div class="form-group col-md-4">
                <label>Late grace (minutes)</label>
                <input class="form-control" type="number" name="late_grace_minutes" value="{{ old('late_grace_minutes', 15) }}" min="0" max="180" required>
            </div>
            <div class="form-group col-md-4">
                <label>Early grace (minutes)</label>
                <input class="form-control" type="number" name="early_grace_minutes" value="{{ old('early_grace_minutes', 15) }}" min="0" max="180" required>
            </div>
            <div class="form-group col-md-4">
                <label>Overtime threshold (minutes)</label>
                <input class="form-control" type="number" name="overtime_threshold_minutes" value="{{ old('overtime_threshold_minutes', 0) }}" min="0" max="480" required>
            </div>
            <div class="form-group col-md-4">
                <label>Overtime rounding (minutes; 0 = exact)</label>
                <input class="form-control" type="number" name="overtime_rounding_minutes" value="{{ old('overtime_rounding_minutes', 0) }}" min="0" max="120" required>
            </div>
            <div class="form-group col-md-4">
                <label>Regular overtime multiplier</label>
                <input class="form-control" type="number" step="0.01" name="regular_overtime_multiplier" value="{{ old('regular_overtime_multiplier', 2) }}" min="0" max="10" required>
            </div>
            <div class="form-group col-md-4">
                <label>Weekly holiday overtime multiplier</label>
                <input class="form-control" type="number" step="0.01" name="weekly_holiday_overtime_multiplier" value="{{ old('weekly_holiday_overtime_multiplier', 2) }}" min="0" max="10" required>
            </div>
            <div class="form-group col-md-4">
                <label>Public holiday overtime multiplier</label>
                <input class="form-control" type="number" step="0.01" name="public_holiday_overtime_multiplier" value="{{ old('public_holiday_overtime_multiplier', 2) }}" min="0" max="10" required>
            </div>
            <div class="form-group col-12">
                <label>Working days</label>
                <div class="d-flex flex-wrap">
                    @foreach([0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'] as $day => $dayName)
                        <label class="mr-3"><input type="checkbox" name="days[]" value="{{ $day }}" @checked(in_array($day, $workingDays, true))> {{ $dayName }}</label>
                    @endforeach
                </div>
            </div>
            <div class="col-12">
                <button class="btn btn-primary" type="submit">Create Schedule</button>
                <a class="btn btn-light" href="{{ route('work-schedules.index') }}">Cancel</a>
            </div>
        </form>
    </div></div>
@include('layouts.partials.footer')
