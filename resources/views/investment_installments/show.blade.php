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
                                <h4 class="card-title mb-1">Investment Agreement Installments</h4>
                                <p class="card-description mb-0">
                                    {{ $investmentInstallment->agreement->agreement_no ?? 'Agreement' }} —
                                    {{ $investmentInstallment->agreement->shareholder->name ?? 'N/A' }}
                                </p>
                            </div>
                            <div class="d-flex">
                                <a href="{{ route('investment-installments.index', ['investment_agreement_id' => $investmentInstallment->investment_agreement_id]) }}"
                                   class="btn btn-light mr-2"><i class="ti-arrow-left"></i> Back to List</a>
                                @can('investmentinstallment-edit')
                                    <a href="{{ route('investment-installments.edit', $investmentInstallment) }}" class="btn btn-primary">
                                        <i class="ti-pencil"></i> Edit
                                    </a>
                                @endcan
                            </div>
                        </div>

                        @include('investment_installments.partials.summary-cards')

                        <div class="card border mb-4">
                            <div class="card-body">
                                <h5 class="card-title">Installment Details</h5>
                                <div class="row">
                                    <div class="col-md-3 mb-3"><small class="text-muted d-block">Installment Number</small><strong>#{{ $investmentInstallment->installment_no }}</strong></div>
                                    <div class="col-md-3 mb-3"><small class="text-muted d-block">Due Date</small><strong>{{ $investmentInstallment->due_date->format('d M, Y') }}</strong></div>
                                    <div class="col-md-3 mb-3"><small class="text-muted d-block">Expected Amount</small><strong>{{ number_format((float) $investmentInstallment->amount, 2) }} BDT</strong></div>
                                    <div class="col-md-3 mb-3"><small class="text-muted d-block">Paid Amount</small><strong>{{ number_format((float) $investmentInstallment->paid_amount, 2) }} BDT</strong></div>
                                    <div class="col-md-3 mb-3"><small class="text-muted d-block">Status</small>
                                        @php
                                            $statusColors = [
                                                \App\Models\InvestmentInstallment::STATUS_PAID => 'success',
                                                \App\Models\InvestmentInstallment::STATUS_PARTIAL_PAID => 'info',
                                                \App\Models\InvestmentInstallment::STATUS_PENDING => 'secondary',
                                                \App\Models\InvestmentInstallment::STATUS_OVERDUE => 'danger',
                                            ];
                                        @endphp
                                        <span class="badge badge-{{ $statusColors[$investmentInstallment->status] ?? 'secondary' }}">{{ $investmentInstallment->status }}</span>
                                    </div>
                                    <div class="col-md-3 mb-3"><small class="text-muted d-block">Note</small><span>{{ $investmentInstallment->note ?: 'N/A' }}</span></div>
                                </div>
                            </div>
                        </div>

                        <h5 class="mb-3">Agreement Schedule</h5>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr><th>Installment</th><th>Due Date</th><th>Amount</th><th>Paid</th><th>Status</th><th></th></tr>
                                </thead>
                                <tbody>
                                    @foreach($agreementInstallments as $installment)
                                        @php
                                            $statusColors = [
                                                \App\Models\InvestmentInstallment::STATUS_PAID => 'success',
                                                \App\Models\InvestmentInstallment::STATUS_PARTIAL_PAID => 'info',
                                                \App\Models\InvestmentInstallment::STATUS_PENDING => 'secondary',
                                                \App\Models\InvestmentInstallment::STATUS_OVERDUE => 'danger',
                                            ];
                                        @endphp
                                        <tr class="{{ $installment->is($investmentInstallment) ? 'table-active' : '' }}">
                                            <td>#{{ $installment->installment_no }}</td>
                                            <td>{{ $installment->due_date->format('d M, Y') }}</td>
                                            <td>{{ number_format((float) $installment->amount, 2) }} BDT</td>
                                            <td>{{ number_format((float) $installment->paid_amount, 2) }} BDT</td>
                                            <td><span class="badge badge-{{ $statusColors[$installment->status] ?? 'secondary' }}">{{ $installment->status }}</span></td>
                                            <td>
                                                @if(! $installment->is($investmentInstallment))
                                                    @can('investmentinstallment-view')
                                                        <a href="{{ route('investment-installments.show', $installment) }}" class="btn btn-light btn-sm" aria-label="View installment">
                                                            <i class="ti-eye"></i>
                                                        </a>
                                                    @endcan
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@include('layouts.partials.footer')
