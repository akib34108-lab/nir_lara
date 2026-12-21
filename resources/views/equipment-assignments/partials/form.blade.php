<form method="POST" action="{{ $assignment ? route('equipment-assignments.update', $assignment) : route('equipment-assignments.store') }}">
    @csrf
    @if($assignment) @method('PUT') @endif
    @if($assignment)
        <div class="form-group"><label>Equipment</label><input class="form-control" value="{{ $assignment->equipment->equipment_code.' — '.$assignment->equipment->name }}" readonly></div>
    @else
        <div class="form-group"><label for="equipment_id">Equipment</label><select id="equipment_id" class="form-control" name="equipment_id" required><option value="">Select available equipment</option>@foreach($equipment as $item)<option value="{{ $item->id }}" @selected(old('equipment_id') == $item->id)>{{ $item->equipment_code }} — {{ $item->name }} ({{ $item->category?->name }})</option>@endforeach</select>@error('equipment_id')<small class="text-danger">{{ $message }}</small>@enderror</div>
    @endif
    <div class="form-row">
        <div class="form-group col-md-6"><label for="project_id">Construction Project</label><select id="project_id" class="form-control" name="project_id"><option value="">— Select project or site —</option>@foreach($projects as $project)<option value="{{ $project->id }}" @selected(old('project_id', $assignment?->project_id) == $project->id)>{{ $project->project_code }} — {{ $project->project_name }}</option>@endforeach</select>@error('project_id')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="form-group col-md-6"><label for="site_id">Property Management Site</label><select id="site_id" class="form-control" name="site_id"><option value="">— Select site or project —</option>@foreach($sites as $site)<option value="{{ $site->id }}" @selected(old('site_id', $assignment?->site_id) == $site->id)>{{ $site->project_code }} — {{ $site->project_name }}</option>@endforeach</select>@error('site_id')<small class="text-danger">{{ $message }}</small>@enderror</div>
    </div>
    <div class="form-row">
        <div class="form-group col-md-4"><label for="responsible_employee_id">Responsible Employee</label><select id="responsible_employee_id" class="form-control" name="responsible_employee_id"><option value="">Not specified</option>@foreach($employees as $employee)<option value="{{ $employee->id }}" @selected(old('responsible_employee_id', $assignment?->responsible_employee_id) == $employee->id)>{{ $employee->first_name }} {{ $employee->last_name }}</option>@endforeach</select>@error('responsible_employee_id')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="form-group col-md-4"><label for="assigned_on">Assignment Date</label><input id="assigned_on" class="form-control" type="date" name="assigned_on" value="{{ old('assigned_on', $assignment?->assigned_on?->format('Y-m-d') ?? now()->toDateString()) }}" required>@error('assigned_on')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="form-group col-md-4"><label for="expected_return_on">Expected Return</label><input id="expected_return_on" class="form-control" type="date" name="expected_return_on" value="{{ old('expected_return_on', $assignment?->expected_return_on?->format('Y-m-d')) }}">@error('expected_return_on')<small class="text-danger">{{ $message }}</small>@enderror</div>
    </div>
    <div class="form-group"><label for="notes">Notes</label><textarea id="notes" class="form-control" name="notes" rows="3">{{ old('notes', $assignment?->notes) }}</textarea>@error('notes')<small class="text-danger">{{ $message }}</small>@enderror</div>
    <button class="btn btn-primary">{{ $assignment ? 'Update Assignment' : 'Assign Equipment' }}</button>
    <a href="{{ route('equipment-assignments.index') }}" class="btn btn-light">Cancel</a>
</form>
