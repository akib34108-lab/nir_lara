@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="d-flex justify-content-between align-items-center mb-3"><h4>Payroll — {{ \Carbon\Carbon::create($payroll->period_year, $payroll->period_month, 1)->format('F Y') }}</h4><a class="btn btn-light" href="{{ route('payrolls.index') }}">Back</a></div>
    <div class="card mb-4"><div class="card-body">
        <p><strong>Status:</strong> {{ ucfirst(str_replace('_', ' ', $payroll->status)) }}</p>
        @can('payroll-edit')
            @if($payroll->status === 'draft')
                <form method="POST" action="{{ route('payrolls.submit', $payroll) }}">@csrf<button class="btn btn-primary">Submit for Company Admin Approval</button></form>
            @endif
        @endcan
        @can('payroll-approve')
            @if($payroll->status === 'pending_approval')
                <form method="POST" action="{{ route('payrolls.approve', $payroll) }}">@csrf<button class="btn btn-success">Approve and Lock Payroll</button></form>
            @endif
        @endcan
    </div></div>
    <div class="card mb-4"><div class="card-body"><div class="table-responsive"><table class="table table-striped"><thead><tr><th>Employee</th><th>Base salary</th><th>Worked days</th><th>OT hours / amount</th><th>Deductions</th><th>Net</th><th>Paid / remaining</th><th>Update</th></tr></thead><tbody>
        @foreach($payroll->lines as $line)
            @php($paid = (float) $line->payments->sum('amount'))
            <tr>
                <td>{{ $line->employee->employee_code }} — {{ $line->employee->first_name }} {{ $line->employee->last_name }}</td>
                <td>{{ number_format($line->base_salary, 2) }}</td><td>{{ $line->worked_days }}</td><td>{{ number_format($line->overtime_minutes / 60, 2) }}h / {{ number_format($line->overtime_amount, 2) }}</td><td>{{ number_format($line->deductions, 2) }}</td><td>{{ number_format($line->net_amount, 2) }}</td><td>{{ number_format($paid, 2) }} / {{ number_format(max(0, $line->net_amount - $paid), 2) }}</td>
                <td>
                    @can('payroll-edit')
                        @if($payroll->status === 'draft')
                            <form method="POST" action="{{ route('payroll-lines.deduction', $line) }}" class="mb-2">@csrf @method('PUT')<input class="form-control form-control-sm mb-1" type="number" step="0.01" min="0" name="deductions" value="{{ $line->deductions }}" required><input class="form-control form-control-sm mb-1" name="remarks" placeholder="Adjustment reason"><button class="btn btn-sm btn-outline-primary">Save deduction</button></form>
                        @endif
                    @endcan
                    @can('payroll-payment-authorize')
                        @if($payroll->status === 'approved' && $paid < $line->net_amount)
                            <form method="POST" action="{{ route('payroll-lines.payments.store', $line) }}">@csrf<input class="form-control form-control-sm mb-1" type="number" step="0.01" min="0.01" max="{{ $line->net_amount - $paid }}" name="amount" placeholder="Payment amount" required><input class="form-control form-control-sm mb-1" type="date" name="paid_on" value="{{ now()->toDateString() }}" required><input class="form-control form-control-sm mb-1" name="reference" placeholder="Reference"><button class="btn btn-sm btn-success">Authorize payment</button></form>
                        @endif
                    @endcan
                </td>
            </tr>
            @if($line->payments->isNotEmpty())
                <tr><td colspan="8"><strong>Payment history:</strong> @foreach($line->payments as $payment)<span class="mr-3">{{ $payment->paid_on->format('Y-m-d') }} — {{ number_format($payment->amount, 2) }} ({{ $payment->reference ?: 'no reference' }})</span>@endforeach</td></tr>
            @endif
        @endforeach
    </tbody></table></div></div></div>
    <div class="card"><div class="card-body"><h5>Approval and Change History</h5><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Time</th><th>Actor</th><th>Event</th><th>Details</th></tr></thead><tbody>
        @forelse($payroll->events as $event)<tr><td>{{ $event->created_at->format('Y-m-d H:i') }}</td><td>{{ $event->actor->name }}</td><td>{{ ucfirst(str_replace('_', ' ', $event->event_type)) }}</td><td>{{ json_encode($event->details) }}</td></tr>@empty<tr><td colspan="4">No payroll history.</td></tr>@endforelse
    </tbody></table></div></div></div>
</div>
@include('layouts.partials.footer')
