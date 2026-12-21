@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('equipment.partials.alerts')
    <div class="card"><div class="card-body">
        <h4 class="card-title">Maintenance Record</h4>
        <p><strong>Equipment:</strong> <a href="{{ route('equipment.show', $equipmentMaintenance->equipment) }}">{{ $equipmentMaintenance->equipment->equipment_code }} — {{ $equipmentMaintenance->equipment->name }}</a></p>
        <p><strong>Type:</strong> {{ ucfirst(str_replace('_',' ',$equipmentMaintenance->maintenance_type)) }} &nbsp; <strong>Status:</strong> {{ ucfirst(str_replace('_',' ',$equipmentMaintenance->status)) }}</p>
        <p><strong>Maintenance Date:</strong> {{ $equipmentMaintenance->maintenance_date->format('Y-m-d') }} &nbsp; <strong>Next:</strong> {{ $equipmentMaintenance->next_maintenance_date?->format('Y-m-d') ?? '—' }}</p>
        <p><strong>Provider:</strong> {{ $equipmentMaintenance->service_provider ?: '—' }} &nbsp; <strong>Cost:</strong> {{ number_format((float) $equipmentMaintenance->maintenance_cost, 2) }} BDT</p>
        <p><strong>Description:</strong> {{ $equipmentMaintenance->description ?: '—' }}</p><p><strong>Notes:</strong> {{ $equipmentMaintenance->notes ?: '—' }}</p>
        @can('equipment-maintenance-edit')<a class="btn btn-outline-primary" href="{{ route('equipment-maintenance.edit', $equipmentMaintenance) }}">Edit</a>@endcan
        <a class="btn btn-light" href="{{ route('equipment-maintenance.index') }}">Back to Maintenance</a>
    </div></div>
</div>
@include('layouts.partials.footer')
