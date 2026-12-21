@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')

<div class="main-panel">
    <div class="content-wrapper">
        <div class="card">
            <div class="card-body">
                @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
                @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div><h4 class="card-title mb-1">Shareholder Refund Details</h4><p class="card-description">{{ $shareholderRefund->refund_reference }}</p></div>
                    <div>
                        <a href="{{ route('shareholder-refunds.index') }}" class="btn btn-light"><i class="ti-arrow-left"></i> Back</a>
                        @if($shareholderRefund->status !== 'Cancelled')
                            @can('refund-edit')
                                <a href="{{ route('shareholder-refunds.edit', $shareholderRefund) }}" class="btn btn-primary"><i class="ti-pencil"></i> Edit</a>
                                <form method="POST" action="{{ route('shareholder-refunds.cancel', $shareholderRefund) }}" class="d-inline" onsubmit="return confirm('Cancel this refund and restore installment balances?')">@csrf @method('PATCH')<button class="btn btn-danger"><i class="ti-na"></i> Cancel Refund</button></form>
                            @endcan
                        @endif
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3 mb-3"><small class="text-muted d-block">Refund Reference</small><strong>{{ $shareholderRefund->refund_reference }}</strong></div>
                    <div class="col-md-3 mb-3"><small class="text-muted d-block">Shareholder</small><strong>{{ $shareholderRefund->shareholder?->name }}</strong></div>
                    <div class="col-md-3 mb-3"><small class="text-muted d-block">Investment Agreement</small><strong>{{ $shareholderRefund->agreement?->agreement_no }}</strong></div>
                    <div class="col-md-3 mb-3"><small class="text-muted d-block">Original Payment</small><strong>{{ $shareholderRefund->payment?->payment_reference ?: 'N/A' }}</strong></div>
                    <div class="col-md-3 mb-3"><small class="text-muted d-block">Refund Date</small><strong>{{ $shareholderRefund->refund_date->format('d M, Y') }}</strong></div>
                    <div class="col-md-3 mb-3"><small class="text-muted d-block">Total Refund</small><strong>{{ number_format((float) $shareholderRefund->amount, 2) }} BDT</strong></div>
                    <div class="col-md-3 mb-3"><small class="text-muted d-block">Refund Method</small><strong>{{ \App\Models\ShareholderRefund::METHODS[$shareholderRefund->refund_method] ?? $shareholderRefund->refund_method }}</strong></div>
                    <div class="col-md-3 mb-3"><small class="text-muted d-block">Status</small><span class="badge badge-{{ $shareholderRefund->status === 'Cancelled' ? 'danger' : 'success' }}">{{ $shareholderRefund->status }}</span></div>
                    <div class="col-md-6 mb-3"><small class="text-muted d-block">Reason</small>{{ $shareholderRefund->refund_reason }}</div>
                    <div class="col-md-6 mb-3"><small class="text-muted d-block">Transaction Reference</small>{{ $shareholderRefund->transaction_reference ?: 'N/A' }}</div>
                    <div class="col-md-12 mb-3"><small class="text-muted d-block">Notes</small>{{ $shareholderRefund->notes ?: 'N/A' }}</div>
                </div>
                <h5>Installment Allocation Refunds</h5>
                <div class="table-responsive">
                    <table class="table table-hover"><thead><tr><th>Installment</th><th>Refunded Allocation Amount</th></tr></thead><tbody>
                    @forelse($shareholderRefund->allocations as $allocation)
                        <tr><td>#{{ $allocation->paymentAllocation?->installment?->installment_no ?? 'N/A' }}</td><td>{{ number_format((float) $allocation->amount, 2) }} BDT</td></tr>
                    @empty
                        <tr><td colspan="2" class="text-center">No installment allocations refunded.</td></tr>
                    @endforelse
                    </tbody></table>
                </div>
                @if($shareholderRefund->document_path)<a href="{{ Storage::disk('public')->url($shareholderRefund->document_path) }}" target="_blank">View supporting document</a>@endif
            </div>
        </div>
    </div>
@include('layouts.partials.footer')
