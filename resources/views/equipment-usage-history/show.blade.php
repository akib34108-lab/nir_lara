@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('equipment.partials.alerts')
    <div class="card"><div class="card-body">
        <h4 class="card-title">Equipment Usage Record</h4>
        <p><strong>Equipment:</strong> <a href="{{ route('equipment.show', $equipmentUsageHistory->equipment) }}">{{ $equipmentUsageHistory->equipment->equipment_code }} — {{ $equipmentUsageHistory->equipment->name }}</a></p>
        <p><strong>Project / Site:</strong> {{ $equipmentUsageHistory->project?->project_name ?? $equipmentUsageHistory->site?->project_name ?? '—' }}</p>
        <p><strong>Start:</strong> {{ $equipmentUsageHistory->started_at->format('Y-m-d H:i') }} &nbsp; <strong>End:</strong> {{ $equipmentUsageHistory->ended_at->format('Y-m-d H:i') }}</p>
        <p><strong>Total Usage:</strong> {{ intdiv($equipmentUsageHistory->duration_minutes, 60) }} hours {{ $equipmentUsageHistory->duration_minutes % 60 }} minutes</p>
        <p><strong>Operator:</strong> {{ $equipmentUsageHistory->operator ? $equipmentUsageHistory->operator->first_name.' '.$equipmentUsageHistory->operator->last_name : '—' }} &nbsp; <strong>Meter Reading:</strong> {{ $equipmentUsageHistory->meter_reading ?? '—' }}</p>
        <p><strong>Recorded By:</strong> {{ $equipmentUsageHistory->recordedBy?->name ?? '—' }}</p><p><strong>Notes:</strong> {{ $equipmentUsageHistory->notes ?: '—' }}</p>
        @can('equipment-usage-edit')<a class="btn btn-outline-primary" href="{{ route('equipment-usage-history.edit', $equipmentUsageHistory) }}">Edit</a>@endcan
        <a class="btn btn-light" href="{{ route('equipment-usage-history.index') }}">Back to Usage History</a>
    </div></div>
</div>
@include('layouts.partials.footer')
