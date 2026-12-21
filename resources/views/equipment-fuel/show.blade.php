@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('equipment.partials.alerts')
    <div class="card"><div class="card-body">
        <h4 class="card-title">Fuel Record</h4>
        <p><strong>Equipment:</strong> <a href="{{ route('equipment.show', $equipmentFuel->equipment) }}">{{ $equipmentFuel->equipment->equipment_code }} — {{ $equipmentFuel->equipment->name }}</a></p>
        <p><strong>Project / Site:</strong> {{ $equipmentFuel->project?->project_name ?? $equipmentFuel->site?->project_name ?? '—' }}</p>
        <p><strong>Fuel Type:</strong> {{ ucfirst($equipmentFuel->fuel_type) }} &nbsp; <strong>Quantity:</strong> {{ number_format((float) $equipmentFuel->quantity, 3) }} {{ $equipmentFuel->unit }}</p>
        <p><strong>Unit Price:</strong> {{ number_format((float) $equipmentFuel->unit_price, 2) }} BDT &nbsp; <strong>Total:</strong> {{ number_format((float) $equipmentFuel->total_cost, 2) }} BDT</p>
        <p><strong>Date:</strong> {{ $equipmentFuel->fuel_date->format('Y-m-d') }} &nbsp; <strong>Meter Reading:</strong> {{ $equipmentFuel->meter_reading ?? '—' }}</p>
        <p><strong>Recorded By:</strong> {{ $equipmentFuel->recordedBy?->name ?? '—' }}</p><p><strong>Notes:</strong> {{ $equipmentFuel->notes ?: '—' }}</p>
        @can('equipment-fuel-edit')<a class="btn btn-outline-primary" href="{{ route('equipment-fuel.edit', $equipmentFuel) }}">Edit</a>@endcan
        <a class="btn btn-light" href="{{ route('equipment-fuel.index') }}">Back to Fuel Records</a>
    </div></div>
</div>
@include('layouts.partials.footer')
