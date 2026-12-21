<form method="POST" action="{{ $record ? route('equipment-maintenance.update', $record) : route('equipment-maintenance.store') }}">
    @csrf
    @if($record) @method('PUT') @endif
    <div class="form-group">
        <label for="equipment_id">Equipment</label>
        <select id="equipment_id" class="form-control" name="equipment_id" required>
            <option value="">Select equipment</option>
            @foreach($equipment as $item)<option value="{{ $item->id }}" @selected(old('equipment_id', $record?->equipment_id) == $item->id)>{{ $item->equipment_code }} — {{ $item->name }}</option>@endforeach
        </select>
        @error('equipment_id')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="form-row">
        <div class="form-group col-md-4"><label for="maintenance_type">Maintenance Type</label><select id="maintenance_type" class="form-control" name="maintenance_type" required>@foreach(['scheduled' => 'Scheduled Maintenance','repair' => 'Repair','emergency_repair' => 'Emergency Repair'] as $value => $label)<option value="{{ $value }}" @selected(old('maintenance_type', $record?->maintenance_type) === $value)>{{ $label }}</option>@endforeach</select>@error('maintenance_type')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="form-group col-md-4"><label for="maintenance_date">Maintenance Date</label><input id="maintenance_date" class="form-control" type="date" name="maintenance_date" value="{{ old('maintenance_date', $record?->maintenance_date?->format('Y-m-d') ?? now()->toDateString()) }}" required>@error('maintenance_date')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="form-group col-md-4"><label for="next_maintenance_date">Next Maintenance Date</label><input id="next_maintenance_date" class="form-control" type="date" name="next_maintenance_date" value="{{ old('next_maintenance_date', $record?->next_maintenance_date?->format('Y-m-d')) }}">@error('next_maintenance_date')<small class="text-danger">{{ $message }}</small>@enderror</div>
    </div>
    <div class="form-row">
        <div class="form-group col-md-4"><label for="service_provider">Service Provider / Workshop</label><input id="service_provider" class="form-control" name="service_provider" value="{{ old('service_provider', $record?->service_provider) }}">@error('service_provider')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="form-group col-md-4"><label for="maintenance_cost">Maintenance Cost (BDT)</label><input id="maintenance_cost" class="form-control" type="number" step="0.01" min="0" name="maintenance_cost" value="{{ old('maintenance_cost', $record?->maintenance_cost ?? '0') }}" required>@error('maintenance_cost')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="form-group col-md-4"><label for="status">Status</label><select id="status" class="form-control" name="status" required>@foreach(['scheduled' => 'Scheduled','in_progress' => 'In Progress','completed' => 'Completed','cancelled' => 'Cancelled'] as $value => $label)<option value="{{ $value }}" @selected(old('status', $record?->status ?? 'scheduled') === $value)>{{ $label }}</option>@endforeach</select>@error('status')<small class="text-danger">{{ $message }}</small>@enderror</div>
    </div>
    <div class="form-group"><label for="description">Description</label><textarea id="description" class="form-control" name="description" rows="2">{{ old('description', $record?->description) }}</textarea>@error('description')<small class="text-danger">{{ $message }}</small>@enderror</div>
    <div class="form-group"><label for="notes">Notes</label><textarea id="notes" class="form-control" name="notes" rows="2">{{ old('notes', $record?->notes) }}</textarea>@error('notes')<small class="text-danger">{{ $message }}</small>@enderror</div>
    <button class="btn btn-primary">{{ $record ? 'Update Maintenance' : 'Save Maintenance' }}</button>
    <a href="{{ route('equipment-maintenance.index') }}" class="btn btn-light">Cancel</a>
</form>
