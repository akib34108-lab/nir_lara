@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="card mb-4"><div class="card-body">
        <h4 class="card-title">Monthly Payroll</h4>
        @can('payroll-create')
            <form method="POST" action="{{ route('payrolls.store') }}" class="form-inline">
                @csrf
                <label class="mr-2">Year</label><input class="form-control mr-2" type="number" name="period_year" value="{{ now()->year }}" min="2000" max="2100" required>
                <label class="mr-2">Month</label><select class="form-control mr-2" name="period_month">@foreach(range(1,12) as $month)<option value="{{ $month }}" @selected($month === now()->month)>{{ \Carbon\Carbon::create()->month($month)->format('F') }}</option>@endforeach</select>
                <button class="btn btn-primary">Prepare Draft</button>
            </form>
            <small class="form-text text-muted mt-2">Payroll preparation requires assigned schedules and verified attendance for the selected period.</small>
        @endcan
    </div></div>
    <div class="card"><div class="card-body"><div class="table-responsive"><table class="table table-striped"><thead><tr><th>Period</th><th>Employees</th><th>Status</th><th>Base</th><th>Overtime</th><th>Net</th><th></th></tr></thead><tbody>
        @forelse($payrollRuns as $run)
            <tr><td>{{ \Carbon\Carbon::create($run->period_year, $run->period_month, 1)->format('F Y') }}</td><td>{{ $run->lines_count }}</td><td>{{ ucfirst(str_replace('_', ' ', $run->status)) }}</td><td>{{ number_format($run->lines_sum_base_salary, 2) }}</td><td>{{ number_format($run->lines_sum_overtime_amount, 2) }}</td><td>{{ number_format($run->lines_sum_net_amount, 2) }}</td><td><a class="btn btn-sm btn-info" href="{{ route('payrolls.show', $run) }}">Open</a></td></tr>
        @empty
            <tr><td colspan="7" class="text-center">No payroll runs yet.</td></tr>
        @endforelse
    </tbody></table></div>{{ $payrollRuns->links() }}</div></div>
</div>
@include('layouts.partials.footer')
