@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('equipment.partials.alerts')
    <div class="card"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3"><h4 class="card-title mb-0">Equipment Fuel Management</h4>@can('equipment-fuel-create')<a class="btn btn-primary" href="{{ route('equipment-fuel.create') }}"><i class="ti-plus"></i> Add Fuel Record</a>@endcan</div>
        <form method="GET" class="form-row align-items-end mb-3">
            <div class="form-group col-md-3"><label for="filter_equipment">Equipment</label><select id="filter_equipment" class="form-control" name="equipment_id"><option value="">All equipment</option>@foreach($equipment as $item)<option value="{{ $item->id }}" @selected(request('equipment_id') == $item->id)>{{ $item->equipment_code }} — {{ $item->name }}</option>@endforeach</select></div>
            <div class="form-group col-md-3"><label for="filter_project">Project</label><select id="filter_project" class="form-control" name="project_id"><option value="">All projects</option>@foreach($projects as $project)<option value="{{ $project->id }}" @selected(request('project_id') == $project->id)>{{ $project->project_code }} — {{ $project->project_name }}</option>@endforeach</select></div>
            <div class="form-group col-md-3"><label for="filter_site">Property Site</label><select id="filter_site" class="form-control" name="site_id"><option value="">All sites</option>@foreach($sites as $site)<option value="{{ $site->id }}" @selected(request('site_id') == $site->id)>{{ $site->project_code }} — {{ $site->project_name }}</option>@endforeach</select></div>
            <div class="form-group col-md-3"><button class="btn btn-outline-primary">Filter</button> <a class="btn btn-light" href="{{ route('equipment-fuel.index') }}">Clear</a></div>
        </form>
        <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Equipment</th><th>Project / Site</th><th>Fuel</th><th>Quantity</th><th>Unit Price</th><th>Total (BDT)</th><th>Date</th><th>Meter</th><th>Actions</th></tr></thead><tbody>
            @forelse($records as $record)
                <tr><td>{{ $record->equipment->equipment_code }} — {{ $record->equipment->name }}</td><td>{{ $record->project?->project_name ?? $record->site?->project_name ?? '—' }}</td><td>{{ ucfirst($record->fuel_type) }}</td><td>{{ number_format((float) $record->quantity, 3) }} {{ $record->unit }}</td><td>{{ number_format((float) $record->unit_price, 2) }}</td><td>{{ number_format((float) $record->total_cost, 2) }}</td><td>{{ $record->fuel_date->format('Y-m-d') }}</td><td>{{ $record->meter_reading ?? '—' }}</td><td class="text-nowrap"><a class="btn btn-sm btn-outline-info" href="{{ route('equipment-fuel.show', $record) }}">View</a>@can('equipment-fuel-edit')<a class="btn btn-sm btn-outline-primary" href="{{ route('equipment-fuel.edit', $record) }}">Edit</a>@endcan @can('equipment-fuel-delete')<form class="d-inline" method="POST" action="{{ route('equipment-fuel.destroy', $record) }}" onsubmit="return confirm('Archive this fuel record?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Archive</button></form>@endcan</td></tr>
            @empty<tr><td colspan="9" class="text-center">No fuel records found.</td></tr>@endforelse
        </tbody></table></div>
        {{ $records->links() }}
    </div></div>
</div>
@include('layouts.partials.footer')
