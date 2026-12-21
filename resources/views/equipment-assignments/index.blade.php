@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('equipment.partials.alerts')
    <div class="card"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="card-title mb-0">Equipment Assignments</h4>
            @can('equipment-assignment-create')<a class="btn btn-primary" href="{{ route('equipment-assignments.create') }}"><i class="ti-plus"></i> Assign Equipment</a>@endcan
        </div>
        <form method="GET" class="form-inline mb-3">
            <select class="form-control mr-2" name="status"><option value="">All statuses</option>@foreach(['active','returned','cancelled'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select>
            <button class="btn btn-outline-primary">Filter</button>
        </form>
        <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Equipment</th><th>Project / Site</th><th>Responsible</th><th>Assigned</th><th>Expected Return</th><th>Actual Return</th><th>Status / Actions</th></tr></thead><tbody>
            @forelse($assignments as $assignment)
                <tr>
                    <td>{{ $assignment->equipment->equipment_code }} — {{ $assignment->equipment->name }}</td>
                    <td>{{ $assignment->project?->project_name ?? $assignment->site?->project_name ?? '—' }}</td>
                    <td>{{ $assignment->responsibleEmployee ? $assignment->responsibleEmployee->first_name.' '.$assignment->responsibleEmployee->last_name : '—' }}</td>
                    <td>{{ $assignment->assigned_on->format('Y-m-d') }}</td>
                    <td>{{ $assignment->expected_return_on?->format('Y-m-d') ?? '—' }}</td>
                    <td>{{ $assignment->actual_return_on?->format('Y-m-d') ?? '—' }}</td>
                    <td>
                        <a href="{{ route('equipment-assignments.show', $assignment) }}" class="btn btn-sm btn-outline-info">View</a>
                        @if($assignment->status === 'active')
                            @can('equipment-assignment-edit')<a href="{{ route('equipment-assignments.edit', $assignment) }}" class="btn btn-sm btn-outline-primary">Edit</a>@endcan
                            @can('equipment-assignment-edit')
                                <form class="d-inline" method="POST" action="{{ route('equipment-assignments.return', $assignment) }}">
                                    @csrf
                                    <input type="hidden" name="actual_return_on" value="{{ now()->toDateString() }}">
                                    <button class="btn btn-sm btn-outline-success" onclick="return confirm('Record this equipment as returned today?')">Return</button>
                                </form>
                            @endcan
                            @can('equipment-assignment-delete')
                                <form class="d-inline" method="POST" action="{{ route('equipment-assignments.destroy', $assignment) }}" onsubmit="return confirm('Cancel this assignment? The history will be retained.')">
                                    @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Cancel</button>
                                </form>
                            @endcan
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center">No equipment assignments found.</td></tr>
            @endforelse
        </tbody></table></div>
        {{ $assignments->links() }}
    </div></div>
</div>
@include('layouts.partials.footer')
