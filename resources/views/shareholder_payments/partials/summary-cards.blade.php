<div class="row mb-3">
    @foreach([
        ['label' => 'Total Payments Received', 'value' => $summary['total_payments'], 'color' => 'primary'],
        ['label' => 'Total Allocated Amount', 'value' => $summary['total_allocated'], 'color' => 'success'],
        ['label' => 'Unallocated Amount', 'value' => $summary['unallocated'], 'color' => 'warning'],
        ['label' => 'Total Outstanding Investment', 'value' => $summary['total_outstanding'], 'color' => 'info'],
    ] as $card)
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card border-left-{{ $card['color'] }}">
                <div class="card-body">
                    <small class="text-muted d-block">{{ $card['label'] }}</small>
                    <strong>{{ number_format((float) $card['value'], 2) }} BDT</strong>
                </div>
            </div>
        </div>
    @endforeach
</div>
