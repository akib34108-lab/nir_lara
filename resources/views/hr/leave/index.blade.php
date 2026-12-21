@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="card mb-4"><div class="card-body">
        <h4 class="card-title">Leave Management</h4>
        @can('leave-create')
            <h5>Submit Leave Request</h5>
            <form method="POST" action="{{ route('leave-requests.store') }}" class="row">
                @csrf
                <div class="form-group col-md-3"><label>Employee</label><select class="form-control" name="employee_id" required>@foreach($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->employee_code }} — {{ $employee->first_name }} {{ $employee->last_name }}</option>@endforeach</select></div>
                <div class="form-group col-md-3"><label>Leave type</label><select class="form-control" name="leave_type_id" required>@foreach($leaveTypes as $leaveType)<option value="{{ $leaveType->id }}">{{ $leaveType->name }}</option>@endforeach</select></div>
                <div class="form-group col-md-2"><label>From</label><input class="form-control" type="date" name="starts_on" required></div>
                <div class="form-group col-md-2"><label>To</label><input class="form-control" type="date" name="ends_on" required></div>
                <div class="form-group col-md-12"><label>Reason</label><textarea class="form-control" name="reason" rows="2" required></textarea></div>
                <div class="form-group col-12"><button class="btn btn-primary">Submit Request</button></div>
            </form>
        @endcan
        @can('leave-manage-settings')
            <hr><h5>Configure Employee Annual Entitlement</h5>
            <form method="POST" action="{{ route('leave-entitlements.store') }}" class="row">
                @csrf
                <div class="form-group col-md-4"><label>Employee</label><select class="form-control" name="employee_id" required>@foreach($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->employee_code }} — {{ $employee->first_name }} {{ $employee->last_name }}</option>@endforeach</select></div>
                <div class="form-group col-md-3"><label>Leave type</label><select class="form-control" name="leave_type_id" required>@foreach($leaveTypes as $leaveType)<option value="{{ $leaveType->id }}">{{ $leaveType->name }}</option>@endforeach</select></div>
                <div class="form-group col-md-2"><label>Year</label><input class="form-control" type="number" name="year" value="{{ now()->year }}" min="2000" max="2100" required></div>
                <div class="form-group col-md-2"><label>Allocated days</label><input class="form-control" type="number" step="0.5" min="0" name="allocated_days" required></div>
                <div class="form-group col-md-2"><label>Carry-forward days</label><input class="form-control" type="number" step="0.5" min="0" name="carried_forward_days" value="0" required></div>
                <div class="form-group col-12"><button class="btn btn-outline-primary">Save Entitlement</button></div>
            </form>
        @endcan
    </div></div>
    @can('leave-manage-settings')
        <div class="card mb-4"><div class="card-body"><h5>Configured Entitlements</h5><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Year</th><th>Employee</th><th>Leave type</th><th>Allocated</th><th>Carry forward</th></tr></thead><tbody>
            @forelse($entitlements as $entitlement)<tr><td>{{ $entitlement->year }}</td><td>{{ $entitlement->employee_code }} — {{ $entitlement->first_name }} {{ $entitlement->last_name }}</td><td>{{ $entitlement->leave_type_name }}</td><td>{{ $entitlement->allocated_days }}</td><td>{{ $entitlement->carried_forward_days }}</td></tr>@empty<tr><td colspan="5">No employee entitlements configured.</td></tr>@endforelse
        </tbody></table></div>{{ $entitlements->links() }}</div></div>
    @endcan
    <div class="card"><div class="card-body"><div class="table-responsive"><table class="table table-striped"><thead><tr><th>Employee</th><th>Leave type</th><th>Dates / days</th><th>Status</th><th>Project reviews</th><th>Actions</th></tr></thead><tbody>
        @forelse($leaveRequests as $leave)
            <tr>
                <td>{{ $leave->employee->employee_code }} — {{ $leave->employee->first_name }} {{ $leave->employee->last_name }}</td>
                <td>{{ $leave->leaveType->name }}</td>
                <td>{{ $leave->starts_on->format('Y-m-d') }} – {{ $leave->ends_on->format('Y-m-d') }}<br>{{ $leave->requested_days }} calendar days</td>
                <td>{{ ucfirst(str_replace('_', ' ', $leave->status)) }}</td>
                <td>@foreach($leave->requiredApprovers as $approver)<div>{{ $approver->manager->name }}: {{ ucfirst($approver->decision) }}</div>@endforeach</td>
                <td>
                    <a class="btn btn-sm btn-info" href="{{ route('leave-requests.show', $leave) }}">History</a>
                    @if($leave->status === 'pending_project_review' && $leave->requiredApprovers->contains(fn ($approver) => $approver->user_id === auth()->id() && $approver->decision === 'pending'))
                        <form method="POST" action="{{ route('leave-requests.project-decision', $leave) }}" class="mt-1">@csrf<select class="form-control form-control-sm mb-1" name="decision"><option value="approved">Approve</option><option value="rejected">Reject</option></select><input class="form-control form-control-sm mb-1" name="remarks" placeholder="Remarks"><button class="btn btn-sm btn-success">Submit review</button></form>
                    @endif
                    @if($leave->status === 'pending_hr_review' && auth()->user()->can('leave-approve-hr'))
                        <form method="POST" action="{{ route('leave-requests.hr-decision', $leave) }}" class="mt-1">@csrf<select class="form-control form-control-sm mb-1" name="decision"><option value="approved">Approve</option><option value="rejected">Reject</option></select><input class="form-control form-control-sm mb-1" name="remarks" placeholder="Remarks"><button class="btn btn-sm btn-primary">HR decision</button></form>
                    @endif
                    @can('leave-override')
                        @if(!in_array($leave->status, ['approved', 'rejected'], true))
                            <form method="POST" action="{{ route('leave-requests.override', $leave) }}" class="mt-1">@csrf<select class="form-control form-control-sm mb-1" name="decision"><option value="approved">Approve override</option><option value="rejected">Reject override</option></select><input class="form-control form-control-sm mb-1" name="remarks" placeholder="Required reason" required><button class="btn btn-sm btn-warning">Override</button></form>
                        @endif
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center">No leave requests found.</td></tr>
        @endforelse
    </tbody></table></div>{{ $leaveRequests->links() }}</div></div>
</div>
@include('layouts.partials.footer')
