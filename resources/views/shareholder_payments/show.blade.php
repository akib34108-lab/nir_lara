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

                        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
                            <div>
                                <h4 class="card-title mb-1">Shareholder Payment Details</h4>
                                <p class="card-description mb-0">{{ $shareholderPayment->payment_reference }}</p>
                            </div>
                            <div class="d-flex flex-wrap">
                                <a href="{{ route('shareholder-payments.index') }}" class="btn btn-light mr-2 mb-2">
                                    <i class="ti-arrow-left"></i> Back to List
                                </a>
                                @can('paymentreceipt-create')
                                    <form method="POST" action="{{ route('payment-receipts.store', $shareholderPayment) }}" class="mr-2 mb-2">
                                        @csrf
                                        <button type="submit" class="btn btn-info">
                                            <i class="ti-file"></i> Generate Receipt
                                        </button>
                                    </form>
                                @endcan
                                @can('shareholderpayment-edit')
                                    <a href="{{ route('shareholder-payments.edit', $shareholderPayment) }}" class="btn btn-primary mb-2">
                                        <i class="ti-pencil"></i> Edit
                                    </a>
                                @endcan
                            </div>
                        </div>

                        <div class="card border mb-4">
                            <div class="card-body">
                                <h5 class="card-title">Payment Information</h5>
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <small class="text-muted d-block">Payment Reference</small>
                                        <strong>{{ $shareholderPayment->payment_reference }}</strong>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <small class="text-muted d-block">Shareholder</small>
                                        <strong>{{ $shareholderPayment->shareholder->name ?? 'N/A' }}</strong>
                                        @if($shareholderPayment->shareholder->shareholder_code ?? false)
                                            <small class="d-block text-muted">{{ $shareholderPayment->shareholder->shareholder_code }}</small>
                                        @endif
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <small class="text-muted d-block">Investment Agreement</small>
                                        <strong>{{ $shareholderPayment->agreement->agreement_no ?? 'N/A' }}</strong>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <small class="text-muted d-block">Payment Date</small>
                                        <strong>{{ $shareholderPayment->payment_date->format('d M, Y') }}</strong>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <small class="text-muted d-block">Payment Amount</small>
                                        <strong>{{ number_format((float) $shareholderPayment->amount, 2) }} BDT</strong>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <small class="text-muted d-block">Allocated Amount</small>
                                        <strong>{{ number_format((float) $shareholderPayment->allocated_amount, 2) }} BDT</strong>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <small class="text-muted d-block">Unallocated Amount</small>
                                        <strong>{{ number_format((float) $shareholderPayment->unallocated_amount, 2) }} BDT</strong>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <small class="text-muted d-block">Payment Method</small>
                                        <strong>{{ \App\Models\ShareholderPayment::METHODS[$shareholderPayment->payment_method] ?? $shareholderPayment->payment_method }}</strong>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <small class="text-muted d-block">Transaction Reference</small>
                                        <span>{{ $shareholderPayment->transaction_reference ?: 'N/A' }}</span>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <small class="text-muted d-block">Allocation Status</small>
                                        @php
                                            $allocationColors = [
                                                \App\Models\ShareholderPayment::ALLOCATION_FULL => 'success',
                                                \App\Models\ShareholderPayment::ALLOCATION_PARTIAL => 'info',
                                                \App\Models\ShareholderPayment::ALLOCATION_UNALLOCATED => 'secondary',
                                            ];
                                        @endphp
                                        <span class="badge badge-{{ $allocationColors[$shareholderPayment->allocation_status] ?? 'secondary' }}">
                                            {{ $shareholderPayment->allocation_status }}
                                        </span>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <small class="text-muted d-block">Receipt</small>
                                        @if($shareholderPayment->receipt_path)
                                            <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($shareholderPayment->receipt_path) }}" target="_blank" rel="noopener">View receipt</a>
                                        @else
                                            <span>N/A</span>
                                        @endif
                                    </div>
                                    <div class="col-md-12 mb-3">
                                        <small class="text-muted d-block">Payment Notes</small>
                                        <span>{{ $shareholderPayment->notes ?: 'N/A' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <h5 class="mb-3">Installment Allocations</h5>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Installment</th>
                                        <th>Due Date</th>
                                        <th>Installment Amount</th>
                                        <th>Payment Allocation</th>
                                        <th>Installment Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($shareholderPayment->allocations as $allocation)
                                        @php
                                            $installment = $allocation->installment;
                                            $statusColors = [
                                                \App\Models\InvestmentInstallment::STATUS_PAID => 'success',
                                                \App\Models\InvestmentInstallment::STATUS_PARTIAL_PAID => 'info',
                                                \App\Models\InvestmentInstallment::STATUS_PENDING => 'secondary',
                                                \App\Models\InvestmentInstallment::STATUS_OVERDUE => 'danger',
                                            ];
                                        @endphp
                                        <tr>
                                            <td>#{{ $installment->installment_no ?? 'N/A' }}</td>
                                            <td>{{ $installment?->due_date?->format('d M, Y') ?? 'N/A' }}</td>
                                            <td>{{ number_format((float) ($installment->amount ?? 0), 2) }} BDT</td>
                                            <td><strong>{{ number_format((float) $allocation->amount, 2) }} BDT</strong></td>
                                            <td>
                                                @if($installment)
                                                    <span class="badge badge-{{ $statusColors[$installment->status] ?? 'secondary' }}">{{ $installment->status }}</span>
                                                @else
                                                    N/A
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center">No installment allocations.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3 text-muted">
                            <small>Recorded by {{ $shareholderPayment->creator->name ?? 'N/A' }}
                                @if($shareholderPayment->updater)
                                    · Last updated by {{ $shareholderPayment->updater->name }}
                                @endif
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@include('layouts.partials.footer')
