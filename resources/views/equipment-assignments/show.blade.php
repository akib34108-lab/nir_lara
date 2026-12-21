@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('equipment.partials.alerts')
    <div class="card"><div class="card-body">
        <h4 class="card-title">Equipment Assignment</h4>
        <div class="row">
            <div class="col-md-6"><strong>Equipment:</strong> <a href="{{ route('equipment.show', $equipmentAssignment->equipment) }}">{{ $equipmentAssignment->equipment->equipment_code }} — {{ $equipmentAssignment->equipment->name }}</a></div>
            <div class="col-md-6"><strong>Project / Site:</strong> {{ $equipmentAssignment->project?->project_name ?? $equipmentAssignment->site?->project_name ?? '—' }}</div>
            <div class="col-md-6 mt-2"><strong>Responsible Employee:</strong> {{ $equipmentAssignment->responsibleEmployee ? $equipmentAssignment->responsibleEmployee->first_name.' '.$equipmentAssignment->responsibleEmployee->last_name : '—' }}</div>
            <div class="col-md-6 mt-2"><strong>Status:</strong> {{ ucfirst($equipmentAssignment->status) }}</div>
            <div class="col-md-6 mt-2"><strong>Assigned:</strong> {{ $equipmentAssignment->assigned_on->format('Y-m-d') }}</div>
            <div class="col-md-6 mt-2"><strong>Expected Return:</strong> {{ $equipmentAssignment->expected_return_on?->format('Y-m-d') ?? '—' }}</div>
            <div class="col-md-6 mt-2"><strong>Actual Return:</strong> {{ $equipmentAssignment->actual_return_on?->format('Y-m-d') ?? '—' }}</div>
            <div class="col-md-6 mt-2"><strong>Assigned By:</strong> {{ $equipmentAssignment->assignedBy?->name ?? '—' }}</div>
        </div>
        <p class="mt-3"><strong>Notes:</strong> {{ $equipmentAssignment->notes ?: '—' }}</p>
        @if($equipmentAssignment->status === 'active')
            @can('equipment-assignment-edit')
                <form method="POST" action="{{ route('equipment-assignments.return', $equipmentAssignment) }}" class="form-inline mt-3">
                    @csrf
                    <label class="mr-2" for="actual_return_on">Return Date</label>
                    <input id="actual_return_on" class="form-control mr-2" type="date" name="actual_return_on" value="{{ now()->toDateString() }}" required>
                    <button class="btn btn-success">Record Return</button>
                </form>
            @endcan
        @endif
        <a href="{{ route('equipment-assignments.index') }}" class="btn btn-light mt-3">Back to Assignments</a>
    </div></div>
</div>
@include('layouts.partials.footer')
