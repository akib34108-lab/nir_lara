@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')

<div class="main-panel">
    <div class="content-wrapper">
        <div class="row">
            <div class="col-lg-12 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">
                        @if(session('success'))
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                {{ session('success') }}
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                            </div>
                        @endif
                        @if($errors->any())
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                {{ $errors->first() }}
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                            </div>
                        @endif

                        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
                            <h4 class="card-title mb-0">Shareholder Payments</h4>
                            @can('shareholderpayment-create')
                                <a href="{{ route('shareholder-payments.create') }}" class="btn btn-primary">
                                    <i class="ti-plus"></i> Record Payment
                                </a>
                            @endcan
                        </div>

                        <form method="GET" action="{{ route('shareholder-payments.index') }}" class="mb-4">
                            <div class="form-group row">
                                <div class="col-lg-3 col-md-6 mb-2">
                                    <label for="search">Search</label>
                                    <input id="search" type="text" name="search" class="form-control"
                                           value="{{ request('search') }}" placeholder="Reference, shareholder or agreement">
                                </div>
                                <div class="col-lg-2 col-md-6 mb-2">
                                    <label for="shareholder_id">Shareholder</label>
                                    <select id="shareholder_id" name="shareholder_id" class="form-control">
                                        <option value="">All Shareholders</option>
                                        @foreach($shareholders as $shareholder)
                                            <option value="{{ $shareholder->id }}" {{ request('shareholder_id') == $shareholder->id ? 'selected' : '' }}>
                                                {{ $shareholder->shareholder_code }} - {{ $shareholder->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6 mb-2">
                                    <label for="payment_method">Payment Method</label>
                                    <select id="payment_method" name="payment_method" class="form-control">
                                        <option value="">All Methods</option>
                                        @foreach(\App\Models\ShareholderPayment::METHODS as $method => $label)
                                            <option value="{{ $method }}" {{ request('payment_method') === $method ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-lg-3 col-md-6 mb-2">
                                    <label for="allocation_status">Allocation Status</label>
                                    <select id="allocation_status" name="allocation_status" class="form-control">
                                        <option value="">All Statuses</option>
                                        @foreach(\App\Models\ShareholderPayment::ALLOCATION_STATUSES as $status)
                                            <option value="{{ $status }}" {{ request('allocation_status') === $status ? 'selected' : '' }}>{{ $status }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm"><i class="ti-search"></i> Filter</button>
                            <a href="{{ route('shareholder-payments.index') }}" class="btn btn-light btn-sm">Clear</a>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Payment Reference</th>
                                        <th>Shareholder</th>
                                        <th>Investment Agreement</th>
                                        <th>Payment Date</th>
                                        <th>Payment Amount</th>
                                        <th>Method</th>
                                        <th>Allocation Status</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($payments as $payment)
                                        @php
                                            $allocationColors = [
                                                \App\Models\ShareholderPayment::ALLOCATION_FULL => 'success',
                                                \App\Models\ShareholderPayment::ALLOCATION_PARTIAL => 'info',
                                                \App\Models\ShareholderPayment::ALLOCATION_UNALLOCATED => 'secondary',
                                            ];
                                        @endphp
                                        <tr>
                                            <td><strong>{{ $payment->payment_reference }}</strong>
                                                @if($payment->transaction_reference)
                                                    <br><small class="text-muted">{{ $payment->transaction_reference }}</small>
                                                @endif
                                            </td>
                                            <td>{{ $payment->shareholder->name ?? 'N/A' }}
                                                @if($payment->shareholder->shareholder_code ?? false)
                                                    <br><small class="text-muted">{{ $payment->shareholder->shareholder_code }}</small>
                                                @endif
                                            </td>
                                            <td>{{ $payment->agreement->agreement_no ?? 'N/A' }}</td>
                                            <td>{{ $payment->payment_date->format('d M, Y') }}</td>
                                            <td><strong>{{ number_format((float) $payment->amount, 2) }} BDT</strong></td>
                                            <td>{{ \App\Models\ShareholderPayment::METHODS[$payment->payment_method] ?? $payment->payment_method }}</td>
                                            <td>
                                                <span class="badge badge-{{ $allocationColors[$payment->allocation_status] ?? 'secondary' }}">
                                                    {{ $payment->allocation_status }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="dropdown">
                                                    <button class="btn btn-light btn-sm" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                        <i class="ti-more-alt"></i>
                                                    </button>
                                                    <div class="dropdown-menu dropdown-menu-right">
                                                        @can('shareholderpayment-view')
                                                            <a class="dropdown-item" href="{{ route('shareholder-payments.show', $payment) }}">
                                                                <i class="ti-eye mr-2"></i> View
                                                            </a>
                                                        @endcan
                                                        @can('shareholderpayment-edit')
                                                            <a class="dropdown-item" href="{{ route('shareholder-payments.edit', $payment) }}">
                                                                <i class="ti-pencil mr-2"></i> Edit
                                                            </a>
                                                        @endcan
                                                        @can('shareholderpayment-delete')
                                                            <form method="POST" action="{{ route('shareholder-payments.destroy', $payment) }}"
                                                                  onsubmit="return confirm('Are you sure you want to delete this payment?')">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="dropdown-item text-danger">
                                                                    <i class="ti-trash mr-2"></i> Delete
                                                                </button>
                                                            </form>
                                                        @endcan
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="8" class="text-center">No shareholder payments found.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3 d-flex justify-content-center">
                            {{ $payments->withQueryString()->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@include('layouts.partials.footer')
