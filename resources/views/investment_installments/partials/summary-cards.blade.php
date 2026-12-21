@php
    $summaryCards = [
        ['label' => 'Total Investment Amount', 'value' => $summary['total_investment'], 'color' => 'primary'],
        ['label' => 'Down Payment', 'value' => $summary['down_payment'], 'color' => 'warning'],
        ['label' => 'Total Scheduled Amount', 'value' => $summary['total_scheduled'], 'color' => 'info'],
        ['label' => 'Total Paid', 'value' => $summary['total_paid'], 'color' => 'success'],
        ['label' => 'Total Outstanding', 'value' => $summary['total_outstanding'], 'color' => 'warning'],
    ];
@endphp

<div class="row mb-3">
    @foreach($summaryCards as $card)
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card border-left-{{ $card['color'] }}">
                <div class="card-body">
                    <small class="text-muted d-block">{{ $card['label'] }}</small>
                    <strong>{{ number_format((float) $card['value'], 2) }} BDT</strong>
                </div>
            </div>
        </div>
    @endforeach

    <div class="col-md-2 col-sm-4 mb-3">
        <div class="card">
            <div class="card-body">
                <small class="text-muted d-block">Installments</small>
                <strong>{{ $summary['installment_count'] }}</strong>
            </div>
        </div>
    </div>
    @foreach([
        ['label' => 'Paid', 'status' => \App\Models\InvestmentInstallment::STATUS_PAID, 'color' => 'success'],
        ['label' => 'Partial Paid', 'status' => \App\Models\InvestmentInstallment::STATUS_PARTIAL_PAID, 'color' => 'info'],
        ['label' => 'Pending', 'status' => \App\Models\InvestmentInstallment::STATUS_PENDING, 'color' => 'secondary'],
        ['label' => 'Overdue', 'status' => \App\Models\InvestmentInstallment::STATUS_OVERDUE, 'color' => 'danger'],
    ] as $card)
        <div class="col-md-2 col-sm-4 mb-3">
            <div class="card">
                <div class="card-body">
                    <small class="text-muted d-block">{{ $card['label'] }}</small>
                    <strong><span class="badge badge-{{ $card['color'] }}">{{ $summary['status_counts'][$card['status']] }}</span></strong>
                </div>
            </div>
        </div>
    @endforeach
</div>
