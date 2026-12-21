@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')

<div class="main-panel">
    <div class="content-wrapper">
        <div class="row">
            <div class="col-lg-12 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
                            <div>
                                <h4 class="card-title mb-1">Investment Agreement Details</h4>
                                <p class="card-description mb-0">{{ $investmentAgreement->agreement_no }}</p>
                            </div>
                            <div class="d-flex">
                                <a href="{{ route('investment-agreements.index') }}" class="btn btn-light mr-2">
                                    <i class="ti-arrow-left"></i> Back to List
                                </a>
                                @can('investmentagreement-edit')
                                    <a href="{{ route('investment-agreements.edit', $investmentAgreement) }}" class="btn btn-primary mr-2">
                                        <i class="ti-pencil"></i> Edit Agreement
                                    </a>
                                @endcan
                                @if((int) $investmentAgreement->status === 1)
                                    @can('investmentinstallment-create')
                                        <a href="{{ route('investment-installments.create', [
                                            'shareholder_id' => $investmentAgreement->shareholder_id,
                                            'investment_agreement_id' => $investmentAgreement->id,
                                        ]) }}" class="btn btn-success">
                                            <i class="ti-plus"></i> Add Installments
                                        </a>
                                    @endcan
                                @endif
                            </div>
                        </div>

                        @include('investment_installments.partials.summary-cards', ['summary' => $installmentSummary])

                        <div class="card border mb-4">
                            <div class="card-body">
                                <h5 class="card-title">Agreement Information</h5>
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <small class="text-muted d-block">Shareholder</small>
                                        <strong>{{ $investmentAgreement->shareholder->name ?? 'N/A' }}</strong>
                                        @if($investmentAgreement->shareholder)
                                            <small class="text-muted d-block">{{ $investmentAgreement->shareholder->shareholder_code }}</small>
                                        @endif
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <small class="text-muted d-block">Agreement Date</small>
                                        <strong>{{ $investmentAgreement->agreement_date?->format('d M, Y') ?? 'N/A' }}</strong>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <small class="text-muted d-block">Agreement Amount</small>
                                        <strong>{{ number_format((float) $investmentAgreement->total_amount, 2) }} BDT</strong>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <small class="text-muted d-block">Agreement Status</small>
                                        @php
                                            $agreementStatusLabels = [1 => 'Active', 2 => 'Completed', 3 => 'Cancelled'];
                                            $agreementStatusColors = [1 => 'success', 2 => 'primary', 3 => 'danger'];
                                        @endphp
                                        <span class="badge badge-{{ $agreementStatusColors[$investmentAgreement->status] ?? 'secondary' }}">
                                            {{ $agreementStatusLabels[$investmentAgreement->status] ?? 'Unknown' }}
                                        </span>
                                    </div>
                                    @if($investmentAgreement->description)
                                        <div class="col-md-12">
                                            <small class="text-muted d-block">Description</small>
                                            <p class="mb-0">{{ $investmentAgreement->description }}</p>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="mb-0">Installment Schedule</h5>
                            <a href="{{ route('investment-installments.index', ['investment_agreement_id' => $investmentAgreement->id]) }}"
                               class="btn btn-light btn-sm">View All Installments</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Installment</th>
                                        <th>Due Date</th>
                                        <th>Amount</th>
                                        <th>Paid</th>
                                        <th>Status</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($investmentAgreement->installments as $installment)
                                        @php
                                            $installmentStatusColors = [
                                                \App\Models\InvestmentInstallment::STATUS_PAID => 'success',
                                                \App\Models\InvestmentInstallment::STATUS_PARTIAL_PAID => 'info',
                                                \App\Models\InvestmentInstallment::STATUS_PENDING => 'secondary',
                                                \App\Models\InvestmentInstallment::STATUS_OVERDUE => 'danger',
                                            ];
                                        @endphp
                                        <tr>
                                            <td>#{{ $installment->installment_no }}</td>
                                            <td>{{ $installment->due_date->format('d M, Y') }}</td>
                                            <td>{{ number_format((float) $installment->amount, 2) }} BDT</td>
                                            <td>{{ number_format((float) $installment->paid_amount, 2) }} BDT</td>
                                            <td>
                                                <span class="badge badge-{{ $installmentStatusColors[$installment->status] ?? 'secondary' }}">
                                                    {{ $installment->status }}
                                                </span>
                                            </td>
                                            <td>
                                                @can('investmentinstallment-view')
                                                    <a href="{{ route('investment-installments.show', $installment) }}" class="btn btn-light btn-sm">
                                                        <i class="ti-eye"></i> View
                                                    </a>
                                                @endcan
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="text-center">No installments scheduled for this agreement.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@include('layouts.partials.footer')