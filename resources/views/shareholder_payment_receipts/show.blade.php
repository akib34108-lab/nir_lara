@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')

<div class="main-panel">
    <div class="content-wrapper">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div><h4 class="card-title mb-1">Payment Receipt</h4><p class="card-description">{{ $paymentReceipt->receipt_no }}</p></div>
                    <div>
                        <a href="{{ route('payment-receipts.index') }}" class="btn btn-light"><i class="ti-arrow-left"></i> Back</a>
                        <a href="{{ route('payment-receipts.print', $paymentReceipt) }}" target="_blank" class="btn btn-primary"><i class="ti-printer"></i> Print / Reprint</a>
                    </div>
                </div>
                @php($snapshot = $paymentReceipt->payment_snapshot ?? [])
                <div class="row">
                    <div class="col-md-3 mb-3"><small class="text-muted d-block">Receipt Number</small><strong>{{ $paymentReceipt->receipt_no }}</strong></div>
                    <div class="col-md-3 mb-3"><small class="text-muted d-block">Payment Reference</small><strong>{{ $snapshot['payment_reference'] ?? $paymentReceipt->payment?->payment_reference }}</strong></div>
                    <div class="col-md-3 mb-3"><small class="text-muted d-block">Payment Date</small><strong>{{ $snapshot['payment_date'] ? \Carbon\Carbon::parse($snapshot['payment_date'])->format('d M, Y') : 'N/A' }}</strong></div>
                    <div class="col-md-3 mb-3"><small class="text-muted d-block">Payment Amount</small><strong>{{ number_format((float) ($snapshot['amount'] ?? $paymentReceipt->payment?->amount), 2) }} BDT</strong></div>
                    <div class="col-md-6 mb-3"><small class="text-muted d-block">Shareholder</small><strong>{{ $snapshot['shareholder']['name'] ?? $paymentReceipt->payment?->shareholder?->name }}</strong><br><small>{{ $snapshot['shareholder']['code'] ?? '' }}</small></div>
                    <div class="col-md-3 mb-3"><small class="text-muted d-block">Agreement</small><strong>{{ $snapshot['agreement']['agreement_no'] ?? $paymentReceipt->payment?->agreement?->agreement_no }}</strong></div>
                    <div class="col-md-3 mb-3"><small class="text-muted d-block">Payment Method</small><strong>{{ $snapshot['payment_method'] ?? 'N/A' }}</strong></div>
                </div>
                <h5 class="mt-3">Installment Allocations</h5>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>Installment</th><th>Due Date</th><th>Allocated Amount</th></tr></thead>
                        <tbody>
                        @foreach($snapshot['allocations'] ?? [] as $allocation)
                            <tr><td>#{{ $allocation['installment_no'] }}</td><td>{{ $allocation['due_date'] ? \Carbon\Carbon::parse($allocation['due_date'])->format('d M, Y') : 'N/A' }}</td><td>{{ number_format((float) $allocation['amount'], 2) }} BDT</td></tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <small class="text-muted">Issued by {{ $paymentReceipt->issuer->name ?? 'N/A' }} · Reprint count: {{ $paymentReceipt->reprint_count }}</small>
            </div>
        </div>
    </div>
@include('layouts.partials.footer')
