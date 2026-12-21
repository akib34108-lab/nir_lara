@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')

<div class="main-panel">
    <div class="content-wrapper">
        <div class="card">
            <div class="card-body">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="card-title mb-0">Shareholder Refunds</h4>
                    @can('refund-create')
                        <a href="{{ route('shareholder-refunds.create') }}" class="btn btn-primary"><i class="ti-plus"></i> Create Refund</a>
                    @endcan
                </div>
                <form method="GET" class="mb-4">
                    <div class="form-group row">
                        <div class="col-md-3"><input name="search" class="form-control" value="{{ request('search') }}" placeholder="Reference or shareholder"></div>
                        <div class="col-md-3">
                            <select name="shareholder_id" class="form-control">
                                <option value="">All Shareholders</option>
                                @foreach($shareholders as $shareholder)<option value="{{ $shareholder->id }}" {{ request('shareholder_id') == $shareholder->id ? 'selected' : '' }}>{{ $shareholder->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="status" class="form-control">
                                <option value="">All Statuses</option>
                                <option value="Completed" {{ request('status') === 'Completed' ? 'selected' : '' }}>Completed</option>
                                <option value="Cancelled" {{ request('status') === 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-2"><input type="date" name="refund_from" class="form-control" value="{{ request('refund_from') }}"></div>
                        <div class="col-md-2"><input type="date" name="refund_to" class="form-control" value="{{ request('refund_to') }}"></div>
                    </div>
                    <button class="btn btn-primary btn-sm" type="submit"><i class="ti-search"></i> Filter</button>
                    <a class="btn btn-light btn-sm" href="{{ route('shareholder-refunds.index') }}">Clear</a>
                </form>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>Refund Reference</th><th>Shareholder</th><th>Agreement</th><th>Original Payment</th><th>Refund Date</th><th>Total Refund</th><th>Reason</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                        @forelse($refunds as $refund)
                            <tr>
                                <td><strong>{{ $refund->refund_reference }}</strong></td>
                                <td>{{ $refund->shareholder?->name ?? 'N/A' }}</td>
                                <td>{{ $refund->agreement?->agreement_no ?? 'N/A' }}</td>
                                <td>{{ $refund->payment?->payment_reference ?? 'N/A' }}</td>
                                <td>{{ $refund->refund_date->format('d M, Y') }}</td>
                                <td><strong>{{ number_format((float) $refund->amount, 2) }} BDT</strong></td>
                                <td>{{ $refund->refund_reason }}</td>
                                <td><span class="badge badge-{{ $refund->status === 'Cancelled' ? 'danger' : 'success' }}">{{ $refund->status }}</span></td>
                                <td>
                                    <a class="btn btn-light btn-sm" href="{{ route('shareholder-refunds.show', $refund) }}"><i class="ti-eye"></i></a>
                                    @if($refund->status !== 'Cancelled')
                                        @can('refund-edit')
                                            <a class="btn btn-light btn-sm" href="{{ route('shareholder-refunds.edit', $refund) }}"><i class="ti-pencil"></i></a>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center">No refunds found.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3 d-flex justify-content-center">{{ $refunds->links() }}</div>
            </div>
        </div>
    </div>
@include('layouts.partials.footer')
