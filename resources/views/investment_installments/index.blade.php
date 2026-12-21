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
                            <h4 class="card-title mb-0">Investment Installments</h4>
                            @can('investmentinstallment-create')
                                <a href="{{ route('investment-installments.create') }}" class="btn btn-primary">
                                    <i class="ti-plus"></i> Add Installments
                                </a>
                            @endcan
                        </div>

                        <form method="GET" action="{{ route('investment-installments.index') }}" class="mb-4">
                            <div class="form-group row">
                                <div class="col-lg-3 col-md-6 mb-2">
                                    <label for="search">Search</label>
                                    <input id="search" type="text" name="search" class="form-control"
                                           value="{{ request('search') }}" placeholder="Installment, agreement or shareholder">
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
                                    <label for="investment_agreement_id">Agreement</label>
                                    <select id="investment_agreement_id" name="investment_agreement_id" class="form-control">
                                        <option value="">All Agreements</option>
                                        @foreach($agreements as $agreement)
                                            <option value="{{ $agreement->id }}" {{ request('investment_agreement_id') == $agreement->id ? 'selected' : '' }}>
                                                {{ $agreement->agreement_no }} - {{ $agreement->shareholder->name ?? 'N/A' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-lg-3 col-md-6 mb-2">
                                    <label>Due Date Range</label>
                                    <div class="d-flex">
                                        <input type="date" name="due_from" class="form-control mr-2" value="{{ request('due_from') }}" aria-label="Due from">
                                        <input type="date" name="due_to" class="form-control" value="{{ request('due_to') }}" aria-label="Due to">
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm"><i class="ti-search"></i> Filter</button>
                            <a href="{{ route('investment-installments.index') }}" class="btn btn-light btn-sm">Clear</a>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Installment</th>
                                        <th>Agreement</th>
                                        <th>Shareholder</th>
                                        <th>Due Date</th>
                                        <th>Amount</th>
                                        <th>Paid</th>
                                        <th>Status</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($installments as $installment)
                                        @php
                                            $statusColors = [
                                                \App\Models\InvestmentInstallment::STATUS_PAID => 'success',
                                                \App\Models\InvestmentInstallment::STATUS_PARTIAL_PAID => 'info',
                                                \App\Models\InvestmentInstallment::STATUS_PENDING => 'secondary',
                                                \App\Models\InvestmentInstallment::STATUS_OVERDUE => 'danger',
                                            ];
                                        @endphp
                                        <tr>
                                            <td><strong>#{{ $installment->installment_no }}</strong></td>
                                            <td>
                                                <strong>{{ $installment->agreement->agreement_no ?? 'N/A' }}</strong>
                                            </td>
                                            <td>
                                                {{ $installment->agreement->shareholder->name ?? 'N/A' }}
                                                @if($installment->agreement->shareholder->shareholder_code ?? false)
                                                    <br><small class="text-muted">{{ $installment->agreement->shareholder->shareholder_code }}</small>
                                                @endif
                                            </td>
                                            <td>{{ $installment->due_date->format('d M, Y') }}</td>
                                            <td><strong>{{ number_format((float) $installment->amount, 2) }} BDT</strong></td>
                                            <td>{{ number_format((float) $installment->paid_amount, 2) }} BDT</td>
                                            <td><span class="badge badge-{{ $statusColors[$installment->status] ?? 'secondary' }}">{{ $installment->status }}</span></td>
                                            <td>
                                                <div class="dropdown">
                                                    <button class="btn btn-light btn-sm" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                        <i class="ti-more-alt"></i>
                                                    </button>
                                                    <div class="dropdown-menu dropdown-menu-right">
                                                        @can('investmentinstallment-view')
                                                            <a class="dropdown-item" href="{{ route('investment-installments.show', $installment) }}">
                                                                <i class="ti-eye mr-2"></i> View
                                                            </a>
                                                        @endcan
                                                        @can('investmentinstallment-edit')
                                                            <a class="dropdown-item" href="{{ route('investment-installments.edit', $installment) }}">
                                                                <i class="ti-pencil mr-2"></i> Edit
                                                            </a>
                                                        @endcan
                                                        @can('investmentinstallment-delete')
                                                            <form method="POST" action="{{ route('investment-installments.destroy', $installment) }}"
                                                                  onsubmit="return confirm('Are you sure you want to delete this installment?')">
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
                                        <tr><td colspan="8" class="text-center">No investment installments found.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3 d-flex justify-content-center">
                            {{ $installments->withQueryString()->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@include('layouts.partials.footer')
