@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('equipment.partials.alerts')
    <div class="card mb-4"><div class="card-body">
        <div class="d-flex justify-content-between">
            <div><h4 class="card-title">{{ $equipment->name }} <small class="text-muted">{{ $equipment->equipment_code }}</small></h4><p>{{ $equipment->description ?: 'No description' }}</p></div>
            @can('equipment-edit')<a class="btn btn-outline-primary align-self-start" href="{{ route('equipment.edit', $equipment) }}">Edit</a>@endcan
        </div>
        <div class="row">
            <div class="col-md-3"><strong>Category:</strong> {{ $equipment->category?->name ?? '—' }}</div>
            <div class="col-md-3"><strong>Brand / Model:</strong> {{ trim(($equipment->brand ?: '').' '.($equipment->model ?: '')) ?: '—' }}</div>
            <div class="col-md-3"><strong>Serial:</strong> {{ $equipment->serial_number ?: '—' }}</div>
            <div class="col-md-3"><strong>Availability:</strong> {{ $equipment->availability }}</div>
        </div>
        <div class="row mt-2">
            <div class="col-md-3"><strong>Purchase Date:</strong> {{ $equipment->purchase_date?->format('Y-m-d') ?? '—' }}</div>
            <div class="col-md-3"><strong>Purchase Price:</strong> {{ $equipment->purchase_price !== null ? number_format((float) $equipment->purchase_price, 2).' BDT' : '—' }}</div>
            <div class="col-md-3"><strong>Meter:</strong> {{ ['none' => 'None', 'operating_hours' => 'Operating hours', 'odometer_km' => 'Odometer (km)'][$equipment->meter_type] ?? '—' }}</div>
            <div class="col-md-3">
                <strong>Current Location:</strong>
                {{ $equipment->activeAssignment?->project?->project_name ?? $equipment->activeAssignment?->site?->project_name ?? '—' }}
            </div>
        </div>
        @if($equipment->image_path)<img class="mt-3" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($equipment->image_path) }}" alt="{{ $equipment->name }}" style="max-height:180px">@endif
        <a href="{{ route('equipment.index') }}" class="btn btn-light mt-3">Back to Equipment</a>
    </div></div>
    <div class="card mb-3"><div class="card-body">
        <div class="d-flex justify-content-between"><h5>Assignment History</h5>@can('equipment-assignment-create')<a href="{{ route('equipment-assignments.create') }}" class="btn btn-sm btn-outline-primary">Assign Equipment</a>@endcan</div>
        <div class="table-responsive"><table class="table"><thead><tr><th>Project / Site</th><th>Assigned To</th><th>Assigned</th><th>Returned</th><th>Status</th></tr></thead><tbody>
            @forelse($assignments as $assignment)<tr><td>{{ $assignment->project?->project_name ?? $assignment->site?->project_name ?? '—' }}</td><td>{{ $assignment->responsibleEmployee?->first_name.' '.$assignment->responsibleEmployee?->last_name ?? '—' }}</td><td>{{ $assignment->assigned_on->format('Y-m-d') }}</td><td>{{ $assignment->actual_return_on?->format('Y-m-d') ?? '—' }}</td><td>{{ ucfirst($assignment->status) }}</td></tr>@empty<tr><td colspan="5">No assignment history.</td></tr>@endforelse
        </tbody></table></div>
    </div></div>
    @can('equipment-maintenance-list')
    <div class="card mb-3"><div class="card-body"><h5>Maintenance History</h5>
        <div class="table-responsive"><table class="table"><thead><tr><th>Date</th><th>Type</th><th>Next</th><th>Cost (BDT)</th><th>Status</th></tr></thead><tbody>
            @forelse($maintenanceRecords as $record)<tr><td>{{ $record->maintenance_date->format('Y-m-d') }}</td><td>{{ ucfirst(str_replace('_', ' ', $record->maintenance_type)) }}</td><td>{{ $record->next_maintenance_date?->format('Y-m-d') ?? '—' }}</td><td>{{ number_format((float) $record->maintenance_cost, 2) }}</td><td>{{ ucfirst($record->status) }}</td></tr>@empty<tr><td colspan="5">No maintenance history.</td></tr>@endforelse
        </tbody></table></div>
    </div></div>
    @endcan
    <div class="card mb-3"><div class="card-body"><h5>Fuel History</h5>
        <div class="table-responsive"><table class="table"><thead><tr><th>Date</th><th>Project / Site</th><th>Fuel</th><th>Quantity</th><th>Total (BDT)</th></tr></thead><tbody>
            @forelse($fuelRecords as $record)<tr><td>{{ $record->fuel_date->format('Y-m-d') }}</td><td>{{ $record->project?->project_name ?? $record->site?->project_name ?? '—' }}</td><td>{{ ucfirst($record->fuel_type) }}</td><td>{{ $record->quantity }} {{ $record->unit }}</td><td>{{ number_format((float) $record->total_cost, 2) }}</td></tr>@empty<tr><td colspan="5">No fuel history.</td></tr>@endforelse
        </tbody></table></div>
    </div></div>
    <div class="card"><div class="card-body"><h5>Usage History</h5>
        <div class="table-responsive"><table class="table"><thead><tr><th>Started</th><th>Project / Site</th><th>Duration</th><th>Operator</th></tr></thead><tbody>
            @forelse($usageRecords as $record)<tr><td>{{ $record->started_at->format('Y-m-d H:i') }}</td><td>{{ $record->project?->project_name ?? $record->site?->project_name ?? '—' }}</td><td>{{ number_format($record->duration_minutes / 60, 2) }} hours</td><td>{{ $record->operator?->first_name.' '.$record->operator?->last_name ?? '—' }}</td></tr>@empty<tr><td colspan="4">No usage history.</td></tr>@endforelse
        </tbody></table></div>
    </div></div>
</div>
@include('layouts.partials.footer')
