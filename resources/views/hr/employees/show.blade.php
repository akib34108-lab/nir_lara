@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>{{ $employee->first_name }} {{ $employee->last_name }} <small class="text-muted">{{ $employee->employee_code }}</small></h4>
        <div><a class="btn btn-primary" href="{{ route('employees.edit', $employee) }}">Edit</a> <a class="btn btn-light" href="{{ route('employees.index') }}">Back</a></div>
    </div>
    <div class="card mb-4"><div class="card-body">
        <h5>Personal and Employment Information</h5>
        <div class="row">
            <div class="col-md-3"><strong>Department</strong><br>{{ $employee->department->name }}</div>
            <div class="col-md-3"><strong>Designation</strong><br>{{ $employee->designation->name }}</div>
            <div class="col-md-3"><strong>Phone</strong><br>{{ $employee->phone }}</div>
            <div class="col-md-3"><strong>Email</strong><br>{{ $employee->email ?: '—' }}</div>
            <div class="col-md-3 mt-3"><strong>Joining date</strong><br>{{ $employee->joining_date->format('Y-m-d') }}</div>
            <div class="col-md-3 mt-3"><strong>Status</strong><br>{{ ucfirst($employee->status) }}</div>
            <div class="col-md-3 mt-3"><strong>Monthly salary</strong><br>{{ number_format((float) $employee->monthly_salary, 2) }}</div>
            <div class="col-md-3 mt-3"><strong>Employment type</strong><br>{{ $employee->employment_type }}</div>
            <div class="col-md-6 mt-3"><strong>Address</strong><br>{{ $employee->address ?: '—' }}</div>
            <div class="col-md-3 mt-3"><strong>NID</strong><br>{{ $employee->nid_number ?: '—' }}</div>
            <div class="col-md-3 mt-3"><strong>Emergency contact</strong><br>{{ $employee->emergency_contact ?: '—' }}</div>
        </div>
    </div></div>
    <div class="card mb-4"><div class="card-body">
        <h5>Login Account</h5>
        @if($employee->user)
            <p class="mb-2"><strong>{{ $employee->user->name }}</strong> — {{ $employee->user->email }}</p>
            @if($employee->user->roles->isNotEmpty())
                <p class="mb-2">System roles:
                    @foreach($employee->user->roles as $role)
                        <span class="badge badge-info">{{ $role->name }}</span>
                    @endforeach
                </p>
            @else
                <p class="text-muted mb-2">No system role assigned.</p>
            @endif
            @can('users-list')
                <a class="btn btn-sm btn-outline-primary" href="{{ route('users-list.index') }}">Manage User Accounts and Roles</a>
            @endcan
        @else
            <p class="text-muted">No login account is linked to this employee.</p>
            @can('employees-edit')
                <form method="POST" action="{{ route('employees.user-account.store', $employee) }}" class="row">
                    @csrf
                    <div class="form-group col-md-4">
                        <label for="account-email">Account email</label>
                        <input class="form-control" type="email" name="account_email" id="account-email" value="{{ old('account_email', $employee->email) }}" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="account-password">Password</label>
                        <input class="form-control" type="password" name="account_password" id="account-password" autocomplete="new-password" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="account-password-confirmation">Confirm password</label>
                        <input class="form-control" type="password" name="account_password_confirmation" id="account-password-confirmation" autocomplete="new-password" required>
                    </div>
                    <div class="col-12"><button class="btn btn-primary" type="submit">Create Login Account</button></div>
                </form>
            @endcan
        @endif
    </div></div>
    <div class="card mb-4"><div class="card-body">
        <div class="d-flex justify-content-between"><h5>Project and Site Assignments</h5><a class="btn btn-sm btn-outline-primary" href="{{ route('employee-assignments.index') }}">Manage Assignments</a></div>
        <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Destination</th><th>Role</th><th>Period</th></tr></thead><tbody>
        @forelse($employee->assignments as $assignment)
            <tr><td>{{ $assignment->project?->project_name ?? $assignment->site?->project_name }}</td><td>{{ $assignment->assignment_role ?: '—' }}</td><td>{{ $assignment->starts_on->format('Y-m-d') }} – {{ $assignment->ends_on?->format('Y-m-d') ?? 'Current' }}</td></tr>
        @empty
            <tr><td colspan="3">No assignment history.</td></tr>
        @endforelse
        </tbody></table></div>
    </div></div>
    <div class="card mb-4"><div class="card-body">
        <div class="d-flex justify-content-between"><h5>Recent Attendance</h5><a class="btn btn-sm btn-outline-primary" href="{{ route('attendance.index', ['employee_id' => $employee->id]) }}">Attendance</a></div>
        <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Date</th><th>Status</th><th>Worked</th><th>Overtime</th><th>Verification</th></tr></thead><tbody>
        @forelse($employee->attendanceDays as $day)
            <tr><td>{{ $day->work_date->format('Y-m-d') }}</td><td>{{ ucfirst(str_replace('_', ' ', $day->status)) }}</td><td>{{ number_format($day->worked_minutes / 60, 2) }}h</td><td>{{ number_format($day->overtime_minutes / 60, 2) }}h</td><td>{{ ucfirst(str_replace('_', ' ', $day->verification_status)) }}</td></tr>
        @empty
            <tr><td colspan="5">No attendance recorded.</td></tr>
        @endforelse
        </tbody></table></div>
    </div></div>
    <div class="card mb-4"><div class="card-body">
        <div class="d-flex justify-content-between"><h5>Employee Documents</h5><a class="btn btn-sm btn-outline-primary" href="{{ route('employee-documents.index') }}">Manage Documents</a></div>
        <ul class="mb-0">@forelse($employee->documents as $document)<li>{{ $document->title }} — <a href="{{ route('employee-documents.download', $document) }}">Download</a></li>@empty<li>No documents uploaded.</li>@endforelse</ul>
    </div></div>
    <div class="card"><div class="card-body">
        <div class="d-flex justify-content-between"><h5>Leave History</h5><a class="btn btn-sm btn-outline-primary" href="{{ route('leave-requests.index') }}">Leave Management</a></div>
        <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Type</th><th>Dates</th><th>Days</th><th>Status</th></tr></thead><tbody>
        @forelse($employee->leaveRequests as $leave)
            <tr><td>{{ $leave->leaveType->name }}</td><td>{{ $leave->starts_on->format('Y-m-d') }} – {{ $leave->ends_on->format('Y-m-d') }}</td><td>{{ $leave->requested_days }}</td><td>{{ ucfirst(str_replace('_', ' ', $leave->status)) }}</td></tr>
        @empty
            <tr><td colspan="4">No leave records.</td></tr>
        @endforelse
        </tbody></table></div>
    </div></div>
@include('layouts.partials.footer')
