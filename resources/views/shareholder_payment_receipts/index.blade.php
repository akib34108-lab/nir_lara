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
                            <div class="alert alert-success">{{ session('success') }}</div>
                        @endif
                        <h4 class="card-title">Payment Receipts</h4>
                        <form method="GET" class="mb-4">
                            <div class="form-group row">
                                <div class="col-md-6"><input name="search" class="form-control" value="{{ request('search') }}" placeholder="Receipt, payment reference or shareholder"></div>
                                <div class="col-md-3">
                                    <select name="status" class="form-control">
                                        <option value="">All Statuses</option>
                                        <option value="Issued" {{ request('status') === 'Issued' ? 'selected' : '' }}>Issued</option>
                                        <option value="Void" {{ request('status') === 'Void' ? 'selected' : '' }}>Void</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <button class="btn btn-primary" type="submit"><i class="ti-search"></i> Filter</button>
                                    <a class="btn btn-light" href="{{ route('payment-receipts.index') }}">Clear</a>
                                </div>
                            </div>
                        </form>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>Receipt Number</th><th>Payment</th><th>Shareholder</th><th>Issue Date</th><th>Reprints</th><th>Status</th><th></th></tr></thead>
                                <tbody>
                                @forelse($receipts as $receipt)
                                    <tr>
                                        <td><strong>{{ $receipt->receipt_no }}</strong></td>
                                        <td>{{ $receipt->payment?->payment_reference ?? 'N/A' }}</td>
                                        <td>{{ $receipt->payment?->shareholder?->name ?? 'N/A' }}</td>
                                        <td>{{ $receipt->issued_at->format('d M, Y') }}</td>
                                        <td>{{ $receipt->reprint_count }}</td>
                                        <td><span class="badge badge-{{ $receipt->status === 'Void' ? 'danger' : 'success' }}">{{ $receipt->status }}</span></td>
                                        <td>
                                            <a class="btn btn-light btn-sm" href="{{ route('payment-receipts.show', $receipt) }}"><i class="ti-eye"></i></a>
                                            <a class="btn btn-light btn-sm" href="{{ route('payment-receipts.print', $receipt) }}" target="_blank"><i class="ti-printer"></i></a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center">No payment receipts found.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3 d-flex justify-content-center">{{ $receipts->links() }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@include('layouts.partials.footer')
