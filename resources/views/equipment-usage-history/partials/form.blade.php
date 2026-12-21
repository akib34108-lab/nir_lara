<form method="POST" action="{{ $equipmentUsageHistory ? route('equipment-usage-history.update', $equipmentUsageHistory) : route('equipment-usage-history.store') }}">
    @csrf
    @if($equipmentUsageHistory) @method('PUT') @endif
    <div class="form-group">
        <label for="equipment_id">Equipment</label>
        <select id="equipment_id" class="form-control" name="equipment_id" required>
            <option value="">Select equipment</option>
            @foreach($equipment as $item)<option value="{{ $item->id }}" @selected(old('equipment_id', $equipmentUsageHistory?->equipment_id) == $item->id)>{{ $item->equipment_code }} — {{ $item->name }}</option>@endforeach
        </select>
        @error('equipment_id')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="form-row">
        <div class="form-group col-md-6"><label for="project_id">Construction Project</label><select id="project_id" class="form-control" name="project_id"><option value="">— Select project or site —</option>@foreach($projects as $project)<option value="{{ $project->id }}" @selected(old('project_id', $equipmentUsageHistory?->project_id) == $project->id)>{{ $project->project_code }} — {{ $project->project_name }}</option>@endforeach</select>@error('project_id')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="form-group col-md-6"><label for="site_id">Property Management Site</label><select id="site_id" class="form-control" name="site_id"><option value="">— Select site or project —</option>@foreach($sites as $site)<option value="{{ $site->id }}" @selected(old('site_id', $equipmentUsageHistory?->site_id) == $site->id)>{{ $site->project_code }} — {{ $site->project_name }}</option>@endforeach</select>@error('site_id')<small class="text-danger">{{ $message }}</small>@enderror</div>
    </div>
    <div class="form-row">
        <div class="form-group col-md-6"><label for="started_at">Start Date &amp; Time</label><input id="started_at" class="form-control" type="datetime-local" name="started_at" value="{{ old('started_at', $equipmentUsageHistory?->started_at?->format('Y-m-d\TH:i')) }}" required>@error('started_at')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="form-group col-md-6"><label for="ended_at">End Date &amp; Time</label><input id="ended_at" class="form-control" type="datetime-local" name="ended_at" value="{{ old('ended_at', $equipmentUsageHistory?->ended_at?->format('Y-m-d\TH:i')) }}" required>@error('ended_at')<small class="text-danger">{{ $message }}</small>@enderror</div>
    </div>
    <div class="form-row">
        <div class="form-group col-md-6"><label for="operator_employee_id">Operator / Responsible Employee</label><select id="operator_employee_id" class="form-control" name="operator_employee_id"><option value="">Not specified</option>@foreach($employees as $employee)<option value="{{ $employee->id }}" @selected(old('operator_employee_id', $equipmentUsageHistory?->operator_employee_id) == $employee->id)>{{ $employee->first_name }} {{ $employee->last_name }}</option>@endforeach</select>@error('operator_employee_id')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="form-group col-md-6"><label for="meter_reading">Meter Reading (if applicable)</label><input id="meter_reading" class="form-control" type="number" step="0.01" min="0" name="meter_reading" value="{{ old('meter_reading', $equipmentUsageHistory?->meter_reading) }}">@error('meter_reading')<small class="text-danger">{{ $message }}</small>@enderror</div>
    </div>
    <div class="form-group"><label for="notes">Notes</label><textarea id="notes" class="form-control" name="notes" rows="3">{{ old('notes', $equipmentUsageHistory?->notes) }}</textarea>@error('notes')<small class="text-danger">{{ $message }}</small>@enderror</div>
    <p class="text-muted">Duration is calculated automatically. Overnight use is supported.</p>
    <button class="btn btn-primary">{{ $equipmentUsageHistory ? 'Update Usage Record' : 'Save Usage Record' }}</button>
    <a href="{{ route('equipment-usage-history.index') }}" class="btn btn-light">Cancel</a>
</form>
