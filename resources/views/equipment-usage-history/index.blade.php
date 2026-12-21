@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('equipment.partials.alerts')
    <div class="card"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3"><h4 class="card-title mb-0">Equipment Usage History</h4>@can('equipment-usage-create')<a class="btn btn-primary" href="{{ route('equipment-usage-history.create') }}"><i class="ti-plus"></i> Add Usage Record</a>@endcan</div>
        <form method="GET" class="form-row align-items-end mb-3">
            <div class="form-group col-md-3"><label for="filter_equipment">Equipment</label><select id="filter_equipment" class="form-control" name="equipment_id"><option value="">All equipment</option>@foreach($equipment as $item)<option value="{{ $item->id }}" @selected(request('equipment_id') == $item->id)>{{ $item->equipment_code }} — {{ $item->name }}</option>@endforeach</select></div>
            <div class="form-group col-md-3"><label for="filter_project">Project</label><select id="filter_project" class="form-control" name="project_id"><option value="">All projects</option>@foreach($projects as $project)<option value="{{ $project->id }}" @selected(request('project_id') == $project->id)>{{ $project->project_code }} — {{ $project->project_name }}</option>@endforeach</select></div>
            <div class="form-group col-md-3"><label for="filter_site">Property Site</label><select id="filter_site" class="form-control" name="site_id"><option value="">All sites</option>@foreach($sites as $site)<option value="{{ $site->id }}" @selected(request('site_id') == $site->id)>{{ $site->project_code }} — {{ $site->project_name }}</option>@endforeach</select></div>
            <div class="form-group col-md-3"><label for="usage_date">Usage Date</label><input id="usage_date" class="form-control" type="date" name="usage_date" value="{{ request('usage_date') }}"></div>
            <div class="form-group col-12"><button class="btn btn-outline-primary">Filter</button> <a class="btn btn-light" href="{{ route('equipment-usage-history.index') }}">Clear</a></div>
        </form>
        <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Equipment</th><th>Project / Site</th><th>Start</th><th>End</th><th>Duration</th><th>Operator</th><th>Meter</th><th>Actions</th></tr></thead><tbody>
            @forelse($records as $record)
                <tr><td>{{ $record->equipment->equipment_code }} — {{ $record->equipment->name }}</td><td>{{ $record->project?->project_name ?? $record->site?->project_name ?? '—' }}</td><td>{{ $record->started_at->format('Y-m-d H:i') }}</td><td>{{ $record->ended_at->format('Y-m-d H:i') }}</td><td>{{ intdiv($record->duration_minutes, 60) }}h {{ $record->duration_minutes % 60 }}m</td><td>{{ $record->operator ? $record->operator->first_name.' '.$record->operator->last_name : '—' }}</td><td>{{ $record->meter_reading ?? '—' }}</td><td class="text-nowrap"><a class="btn btn-sm btn-outline-info" href="{{ route('equipment-usage-history.show', $record) }}">View</a>@can('equipment-usage-edit')<a class="btn btn-sm btn-outline-primary" href="{{ route('equipment-usage-history.edit', $record) }}">Edit</a>@endcan @can('equipment-usage-delete')<form class="d-inline" method="POST" action="{{ route('equipment-usage-history.destroy', $record) }}" onsubmit="return confirm('Archive this usage record?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Archive</button></form>@endcan</td></tr>
            @empty<tr><td colspan="8" class="text-center">No equipment usage records found.</td></tr>@endforelse
        </tbody></table></div>
        {{ $records->links() }}
    </div></div>
</div>
@include('layouts.partials.footer')
