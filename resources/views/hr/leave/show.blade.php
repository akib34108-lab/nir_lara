@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="d-flex justify-content-between mb-3"><h4>Leave Request #{{ $leaveRequest->id }}</h4><a class="btn btn-light" href="{{ route('leave-requests.index') }}">Back</a></div>
    <div class="card mb-4"><div class="card-body">
        <div class="row">
            <div class="col-md-3"><strong>Employee</strong><br>{{ $leaveRequest->employee->first_name }} {{ $leaveRequest->employee->last_name }} ({{ $leaveRequest->employee->employee_code }})</div>
            <div class="col-md-3"><strong>Leave type</strong><br>{{ $leaveRequest->leaveType->name }}</div>
            <div class="col-md-3"><strong>Dates</strong><br>{{ $leaveRequest->starts_on->format('Y-m-d') }} – {{ $leaveRequest->ends_on->format('Y-m-d') }}</div>
            <div class="col-md-3"><strong>Days / status</strong><br>{{ $leaveRequest->requested_days }} / {{ ucfirst(str_replace('_', ' ', $leaveRequest->status)) }}</div>
            <div class="col-12 mt-3"><strong>Reason</strong><p>{{ $leaveRequest->reason }}</p></div>
        </div>
    </div></div>
    <div class="card"><div class="card-body"><h5>Approval and Audit History</h5><div class="table-responsive"><table class="table"><thead><tr><th>Stage</th><th>Actor</th><th>Decision</th><th>Remarks</th><th>Time</th></tr></thead><tbody>
        @forelse($leaveRequest->events as $event)<tr><td>{{ ucfirst(str_replace('_', ' ', $event->stage)) }}</td><td>{{ $event->actor->name }}</td><td>{{ ucfirst($event->decision) }}</td><td>{{ $event->remarks ?: '—' }}</td><td>{{ $event->created_at->format('Y-m-d H:i') }}</td></tr>@empty<tr><td colspan="5">No approval history.</td></tr>@endforelse
    </tbody></table></div></div></div>
</div>
@include('layouts.partials.footer')
