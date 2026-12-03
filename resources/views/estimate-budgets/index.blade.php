@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="main-panel">
    <div class="content-wrapper">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
        @endif
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                    <div>
                        <h4 class="card-title mb-1">Estimate Budgets</h4>
                        <p class="card-description mb-0">Allocate each Site's Project Budget across expenditure categories.</p>
                    </div>
                    @can('estimate-budget-create')
                        <a href="{{ route('estimate-budgets.create') }}" class="btn btn-primary"><i class="ti-plus"></i> Add Estimate Budget</a>
                    @endcan
                </div>

                <form method="GET" action="{{ route('estimate-budgets.index') }}" class="form-inline mb-3">
                    <input type="search" name="search" class="form-control mr-2 mb-2" value="{{ request('search') }}" placeholder="Search Site name or code">
                    <button type="submit" class="btn btn-outline-primary mb-2"><i class="ti-search"></i> Search</button>
                    @if(request()->filled('search'))
                        <a href="{{ route('estimate-budgets.index') }}" class="btn btn-light mb-2 ml-2">Clear</a>
                    @endif
                </form>

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Site / Project</th>
                                <th>Project Budget</th>
                                <th>Allocated</th>
                                <th>Allocation</th>
                                <th>Remaining</th>
                                <th>Categories</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($estimateBudgets as $estimateBudget)
                                @php($projectBudget = (float) ($estimateBudget->site?->estimated_project_budget ?? 0))
                                <tr>
                                    <td>
                                        @if($estimateBudget->site)
                                            <strong>{{ $estimateBudget->site->project_name }}</strong><br>
                                            <small class="text-muted">{{ $estimateBudget->site->project_code }}</small>
                                        @else
                                            Site unavailable
                                        @endif
                                    </td>
                                    <td>{{ number_format($projectBudget, 2) }}</td>
                                    <td>{{ number_format($estimateBudget->totalAllocatedAmount(), 2) }}</td>
                                    <td>{{ number_format($estimateBudget->totalAllocationPercentage(), 2) }}%</td>
                                    <td class="{{ $estimateBudget->remainingAmount() < 0 ? 'text-danger' : '' }}">{{ number_format($estimateBudget->remainingAmount(), 2) }}</td>
                                    <td>{{ $estimateBudget->items->count() }}</td>
                                    <td>{{ $estimateBudget->created_at?->format('d M Y') }}</td>
                                    <td>
                                        <div class="dropdown">
                                            <button class="btn btn-light btn-sm" type="button" data-toggle="dropdown" aria-label="Actions for estimate budget {{ $estimateBudget->id }}">
                                                <i class="ti-more-alt"></i>
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-right">
                                                @can('estimate-budget-list')
                                                    <a class="dropdown-item" href="{{ route('estimate-budgets.show', $estimateBudget) }}"><i class="ti-eye mr-2"></i> View</a>
                                                @endcan
                                                @can('estimate-budget-edit')
                                                    <a class="dropdown-item" href="{{ route('estimate-budgets.edit', $estimateBudget) }}"><i class="ti-pencil mr-2"></i> Edit</a>
                                                @endcan
                                                @can('estimate-budget-delete')
                                                    <form action="{{ route('estimate-budgets.destroy', $estimateBudget) }}" method="POST" onsubmit="return confirm('Delete this Estimate Budget?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="dropdown-item text-danger"><i class="ti-trash mr-2"></i> Delete</button>
                                                    </form>
                                                @endcan
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center">No Estimate Budgets found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3 d-flex justify-content-center">{{ $estimateBudgets->links() }}</div>
            </div>
        </div>
    </div>

@include('layouts.partials.footer')
