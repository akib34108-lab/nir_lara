@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="main-panel">
    <div class="content-wrapper">
        <div class="row">
            <div class="col-lg-12 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">

                        {{-- Success Message --}}
                        @if(session('success'))
                            <div class="alert alert-success">
                                {{ session('success') }}
                            </div>
                        @endif

                        {{-- Error Message --}}
                        @if(session('error'))
                            <div class="alert alert-danger">
                                {{ session('error') }}
                            </div>
                        @endif

                        {{-- Page Header --}}
                        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
                            <h4 class="card-title mb-0">Investment Agreement List</h4>

                            <div class="d-flex align-items-center">
                                <form action="{{ route('investment-agreements.index') }}"
                                    method="GET"
                                    id="agreementSearchForm"
                                    class="d-flex align-items-center mb-0">

                                    <div class="mr-2">
                                        <input type="text"
                                            name="search"
                                            id="agreementSearch"
                                            value="{{ request('search') }}"
                                            class="form-control"
                                            placeholder="Search agreement, shareholder or flat..."
                                            style="width: 280px;">
                                    </div>

                                    @if(request('search'))
                                        <a href="{{ route('investment-agreements.index') }}"
                                        class="btn btn-light mr-2"
                                        title="Clear Search">
                                            <i class="ti-close"></i>
                                        </a>
                                    @endif
                                </form>

                                @can('investmentagreement-create')
                                    <a href="{{ route('investment-agreements.create') }}"
                                    class="btn btn-primary">
                                        <i class="ti-plus"></i> Add Agreement
                                    </a>
                                @endcan
                            </div>
                        </div>

                        {{-- Agreement Table --}}
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Agreement No.</th>
                                        <th>Shareholder</th>
                                        <th>Flat</th>
                                        <th>Agreement Date</th>
                                        <th>Total Amount</th>
                                        <th>Down Payment</th>
                                        <th>Status</th>
                                        <th></th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @forelse($investment_agreements as $agreement)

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
                                            <td>
                                                <div class="dropdown">
                                                    <button class="btn btn-light btn-sm"
                                                            type="button"
                                                            data-toggle="dropdown"
                                                            aria-haspopup="true"
                                                            aria-expanded="false">
                                                        <i class="ti-more-alt"></i>
                                                    </button>

                                                    <div class="dropdown-menu dropdown-menu-right">

                                                        @can('investment-agreement-view')
                                                            <a href="{{ route('investment-agreements.show', $agreement->id) }}"
                                                               class="dropdown-item">
                                                                <i class="ti-eye mr-2"></i> View
                                                            </a>
                                                        @endcan

                                                        @can('investment-agreement-edit')
                                                            <a href="{{ route('investment-agreements.edit', $agreement->id) }}"
                                                               class="dropdown-item">
                                                                <i class="ti-pencil mr-2"></i> Edit
                                                            </a>
                                                        @endcan

                                                        @can('investment-agreement-delete')
                                                            <form action="{{ route('investment-agreements.destroy', $agreement->id) }}"
                                                                  method="POST">
                                                                @csrf
                                                                @method('DELETE')

                                                                <button type="submit"
                                                                        class="dropdown-item text-danger"
                                                                        onclick="return confirm('Are you sure you want to delete this agreement?')">
                                                                    <i class="ti-trash mr-2"></i> Delete
                                                                </button>
                                                            </form>
                                                        @endcan

                                                    </div>
                                                </div>
                                            </td>

                                        </tr>

                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center">
                                                No investment agreements found.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        {{-- Pagination --}}
                        <div class="mt-3 d-flex justify-content-center">
                            {{ $investment_agreements->withQueryString()->links() }}
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

@include('layouts.partials.footer')
