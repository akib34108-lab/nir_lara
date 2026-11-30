@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="main-panel">
    <div class="content-wrapper">
        <div class="row">
            <div class="col-lg-12 grid-margin stretch-card">
                <div class="card">

                    <div class="card-body">

                        {{-- Page Header --}}
                        <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
                            <div>
                                <h4 class="card-title mb-1">Investment Agreement List</h4>
                                <p class="text-muted mb-0">
                                    Manage all shareholder investment agreements
                                </p>
                            </div>

                            @can('investment-agreement-create')
                                <a href="{{ route('investment-agreements.create') }}"
                                class="btn btn-primary">
                                    <i class="ti-plus"></i> Add Agreement
                                </a>
                            @endcan
                        </div>

                        {{-- Success Message --}}
                        @if(session('success'))
                            <div class="alert alert-success alert-dismissible fade show">
                                {{ session('success') }}
                                <button type="button" class="close" data-dismiss="alert">
                                    <span>&times;</span>
                                </button>
                            </div>
                        @endif

                        {{-- Error Message --}}
                        @if(session('error'))
                            <div class="alert alert-danger alert-dismissible fade show">
                                {{ session('error') }}
                                <button type="button" class="close" data-dismiss="alert">
                                    <span>&times;</span>
                                </button>
                            </div>
                        @endif

                        {{-- Search --}}
                        <div class="row mb-3">
                            <div class="col-md-6 col-lg-5">
                                <form action="{{ route('investment-agreements.index') }}"
                                    method="GET"
                                    id="agreementSearchForm">

                                    <div class="input-group">
                                        <input type="text"
                                            name="search"
                                            id="agreementSearch"
                                            class="form-control"
                                            placeholder="Search agreement, shareholder or flat..."
                                            value="{{ request('search') }}">

                                        <div class="input-group-append">
                                            <button class="btn btn-primary" type="submit">
                                                <i class="ti-search"></i>
                                            </button>

                                            @if(request('search'))
                                                <a href="{{ route('investment-agreements.index') }}"
                                                class="btn btn-light"
                                                title="Clear Search">
                                                    <i class="ti-close"></i>
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        {{-- Agreement Table --}}
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered">

                                <thead class="thead-light">
                                    <tr>
                                        <th width="5%">#</th>
                                        <th>Agreement No.</th>
                                        <th>Shareholder</th>
                                        <th>Flat</th>
                                        <th>Agreement Date</th>
                                        <th>Total Amount</th>
                                        <th>Down Payment</th>
                                        <th>Status</th>
                                        <th width="13%" class="text-center">Action</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    @forelse($investment_agreements as $key => $agreement)

                                        @php
                                            $agreementStatuses = [
                                                1 => 'Active',
                                                2 => 'Completed',
                                                3 => 'Cancelled',
                                            ];

                                            $statusColors = [
                                                1 => 'success',
                                                2 => 'primary',
                                                3 => 'danger',
                                            ];

                                            $statusText = $agreementStatuses[$agreement->status] ?? 'Unknown';
                                            $statusColor = $statusColors[$agreement->status] ?? 'secondary';
                                        @endphp

                                        <tr>
                                            <td>
                                                {{ $investment_agreements->firstItem() + $key }}
                                            </td>

                                            {{-- Agreement Number --}}
                                            <td>
                                                <strong>
                                                    {{ $agreement->agreement_no }}
                                                </strong>
                                            </td>

                                            {{-- Shareholder --}}
                                            <td>
                                                @if($agreement->shareholder)
                                                    <div>
                                                        <strong>
                                                            {{ $agreement->shareholder->name }}
                                                        </strong>
                                                    </div>
                                                    <small class="text-muted">
                                                        {{ $agreement->shareholder->shareholder_code }}
                                                    </small>
                                                @else
                                                    <span class="text-muted">N/A</span>
                                                @endif
                                            </td>

                                            {{-- Flat --}}
                                            <td>
                                                @if($agreement->flat)
                                                    <strong>
                                                        {{ $agreement->flat->flat_number }}
                                                    </strong>
                                                    @if($agreement->flat->name)
                                                        <br>
                                                        <small class="text-muted">
                                                            {{ $agreement->flat->name }}
                                                        </small>
                                                    @endif
                                                @else
                                                    <span class="text-muted">N/A</span>
                                                @endif
                                            </td>

                                            {{-- Agreement Date --}}
                                            <td>
                                                {{ $agreement->agreement_date
                                                    ? $agreement->agreement_date->format('d M, Y')
                                                    : 'N/A' }}
                                            </td>

                                            {{-- Total Amount --}}
                                            <td>
                                                <strong>
                                                    {{ number_format((float) $agreement->total_amount, 2) }}
                                                </strong>
                                            </td>

                                            {{-- Down Payment --}}
                                            <td>
                                                {{ number_format((float) $agreement->down_payment, 2) }}
                                            </td>

                                            {{-- Status --}}
                                            <td>
                                                <span class="badge badge-{{ $statusColor }}">
                                                    {{ $statusText }}
                                                </span>
                                            </td>

                                            {{-- Actions --}}
                                            <td class="text-center">

                                                <div class="dropdown">
                                                    <button class="btn btn-sm btn-outline-primary dropdown-toggle"
                                                            type="button"
                                                            data-toggle="dropdown">
                                                        Action
                                                    </button>

                                                    <div class="dropdown-menu dropdown-menu-right">

                                                        @can('investment-agreement-view')
                                                            <a class="dropdown-item"
                                                            href="{{ route('investment-agreements.show', $agreement->id) }}">
                                                                <i class="ti-eye text-info mr-2"></i>
                                                                View
                                                            </a>
                                                        @endcan

                                                        @can('investment-agreement-edit')
                                                            <a class="dropdown-item"
                                                            href="{{ route('investment-agreements.edit', $agreement->id) }}">
                                                                <i class="ti-pencil text-primary mr-2"></i>
                                                                Edit
                                                            </a>
                                                        @endcan

                                                        @can('investment-agreement-delete')
                                                            <div class="dropdown-divider"></div>

                                                            <form action="{{ route('investment-agreements.destroy', $agreement->id) }}"
                                                                method="POST"
                                                                onsubmit="return confirm('Are you sure you want to delete this agreement?')">

                                                                @csrf
                                                                @method('DELETE')

                                                                <button type="submit"
                                                                        class="dropdown-item text-danger">
                                                                    <i class="ti-trash mr-2"></i>
                                                                    Delete
                                                                </button>
                                                            </form>
                                                        @endcan

                                                    </div>
                                                </div>

                                            </td>
                                        </tr>

                                    @empty

                                        <tr>
                                            <td colspan="9" class="text-center py-4">
                                                <i class="ti-files"
                                                style="font-size: 35px; color: #ccc;"></i>

                                                <p class="text-muted mt-2 mb-0">
                                                    No Investment Agreements Found
                                                </p>
                                            </td>
                                        </tr>

                                    @endforelse

                                </tbody>
                            </table>
                        </div>

                        {{-- Pagination --}}
                        @if($investment_agreements->hasPages())
                            <div class="d-flex justify-content-between align-items-center flex-wrap mt-4">

                                <div class="text-muted mb-2">
                                    Showing
                                    {{ $investment_agreements->firstItem() ?? 0 }}
                                    to
                                    {{ $investment_agreements->lastItem() ?? 0 }}
                                    of
                                    {{ $investment_agreements->total() }}
                                    agreements
                                </div>

                                <div>
                                    {{ $investment_agreements->withQueryString()->links() }}
                                </div>

                            </div>
                        @endif

                    </div>
                </div>
            </div>
        </div>

    </div>

@include('layouts.partials.footer')
