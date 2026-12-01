@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="main-panel">
    <div class="content-wrapper">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                    <div>
                        <h4 class="card-title mb-1">Estimate Budget Details</h4>
                        <p class="card-description mb-0">
                            {{ $estimateBudget->site?->project_code }} - {{ $estimateBudget->site?->project_name }}
                        </p>
                    </div>
                    @can('estimate-budget-edit')
                        <a href="{{ route('estimate-budgets.edit', $estimateBudget) }}" class="btn btn-primary"><i class="ti-pencil"></i> Edit</a>
                    @endcan
                </div>

                @php
                    $projectBudget = (float) ($estimateBudget->site?->estimated_project_budget ?? 0);
                    $totalAllocated = $estimateBudget->totalAllocatedAmount();
                @endphp
                <div class="row mb-4">
                    <div class="col-12 col-sm-6 col-xl mb-2"><div class="card border h-100"><div class="card-body py-3"><small class="text-muted d-block">Project Budget</small><strong>{{ number_format($projectBudget, 2) }}</strong></div></div></div>
                    <div class="col-12 col-sm-6 col-xl mb-2"><div class="card border h-100"><div class="card-body py-3"><small class="text-muted d-block">Total Allocated</small><strong>{{ number_format($totalAllocated, 2) }}</strong></div></div></div>
                    <div class="col-12 col-sm-6 col-xl mb-2"><div class="card border h-100"><div class="card-body py-3"><small class="text-muted d-block">Remaining Budget</small><strong>{{ number_format($projectBudget - $totalAllocated, 2) }}</strong></div></div></div>
                    <div class="col-12 col-sm-6 col-xl mb-2"><div class="card border h-100"><div class="card-body py-3"><small class="text-muted d-block">Total Allocation</small><strong>{{ number_format($estimateBudget->totalAllocationPercentage(), 2) }}%</strong></div></div></div>
                    <div class="col-12 col-sm-6 col-xl mb-2"><div class="card border h-100"><div class="card-body py-3"><small class="text-muted d-block">Remaining Budget %</small><strong>{{ number_format($estimateBudget->remainingPercentage(), 2) }}%</strong></div></div></div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>Category</th><th class="text-right">Estimated Amount</th><th class="text-right">Project Budget %</th></tr></thead>
                        <tbody>
                            @foreach($estimateBudget->items as $item)
                                <tr>
                                    <td>{{ $item->category->name }}</td>
                                    <td class="text-right">{{ number_format((float) $item->estimated_amount, 2) }}</td>
                                    <td class="text-right">{{ number_format($item->percentageOf($projectBudget), 2) }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <a href="{{ route('estimate-budgets.index') }}" class="btn btn-light">Back to Estimate Budgets</a>
            </div>
        </div>
    </div>
@include('layouts.partials.footer')
