@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('equipment.partials.alerts')
    <div class="card"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3"><h4 class="card-title mb-0">Equipment Maintenance</h4>@can('equipment-maintenance-create')<a class="btn btn-primary" href="{{ route('equipment-maintenance.create') }}"><i class="ti-plus"></i> Add Record</a>@endcan</div>
        <form method="GET" class="form-inline mb-3">
            <select class="form-control mr-2" name="status"><option value="">All statuses</option>@foreach(['scheduled','in_progress','completed','cancelled'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst(str_replace('_',' ',$status)) }}</option>@endforeach</select>
            <select class="form-control mr-2" name="schedule"><option value="">All dates</option><option value="upcoming" @selected(request('schedule') === 'upcoming')>Upcoming</option><option value="overdue" @selected(request('schedule') === 'overdue')>Overdue</option></select>
            <button class="btn btn-outline-primary">Filter</button>
        </form>
        <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Equipment</th><th>Type</th><th>Maintenance Date</th><th>Next Date</th><th>Provider</th><th>Cost (BDT)</th><th>Status</th><th>Actions</th></tr></thead><tbody>
            @forelse($records as $record)
                <tr>
                    <td>{{ $record->equipment->equipment_code }} — {{ $record->equipment->name }}</td><td>{{ ucfirst(str_replace('_',' ',$record->maintenance_type)) }}</td><td>{{ $record->maintenance_date->format('Y-m-d') }}</td><td>{{ $record->next_maintenance_date?->format('Y-m-d') ?? '—' }} @if($record->next_maintenance_date && $record->next_maintenance_date->lt(today()) && !in_array($record->status,['completed','cancelled']))<span class="badge badge-danger">Overdue</span>@endif</td><td>{{ $record->service_provider ?: '—' }}</td><td>{{ number_format((float) $record->maintenance_cost, 2) }}</td><td>{{ ucfirst(str_replace('_',' ',$record->status)) }}</td>
                    <td class="text-nowrap"><a class="btn btn-sm btn-outline-info" href="{{ route('equipment-maintenance.show', $record) }}">View</a>@can('equipment-maintenance-edit')<a class="btn btn-sm btn-outline-primary" href="{{ route('equipment-maintenance.edit', $record) }}">Edit</a>@endcan @can('equipment-maintenance-delete')<form class="d-inline" method="POST" action="{{ route('equipment-maintenance.destroy', $record) }}" onsubmit="return confirm('Archive this maintenance record?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Archive</button></form>@endcan</td>
                </tr>
            @empty<tr><td colspan="8" class="text-center">No maintenance records found.</td></tr>@endforelse
        </tbody></table></div>
        {{ $records->links() }}
    </div></div>
</div>
@include('layouts.partials.footer')
