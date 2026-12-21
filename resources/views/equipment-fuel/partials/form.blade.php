<form method="POST" action="{{ $equipmentFuel ? route('equipment-fuel.update', $equipmentFuel) : route('equipment-fuel.store') }}">
    @csrf
    @if($equipmentFuel) @method('PUT') @endif
    <div class="form-group">
        <label for="equipment_id">Equipment</label>
        <select id="equipment_id" class="form-control" name="equipment_id" required>
            <option value="">Select equipment</option>
            @foreach($equipment as $item)<option value="{{ $item->id }}" @selected(old('equipment_id', $equipmentFuel?->equipment_id) == $item->id)>{{ $item->equipment_code }} — {{ $item->name }} ({{ ucfirst(str_replace('_',' ',$item->meter_type)) }} meter)</option>@endforeach
        </select>
        @error('equipment_id')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="form-row">
        <div class="form-group col-md-6"><label for="project_id">Construction Project</label><select id="project_id" class="form-control" name="project_id"><option value="">— Select project or site —</option>@foreach($projects as $project)<option value="{{ $project->id }}" @selected(old('project_id', $equipmentFuel?->project_id) == $project->id)>{{ $project->project_code }} — {{ $project->project_name }}</option>@endforeach</select>@error('project_id')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="form-group col-md-6"><label for="site_id">Property Management Site</label><select id="site_id" class="form-control" name="site_id"><option value="">— Select site or project —</option>@foreach($sites as $site)<option value="{{ $site->id }}" @selected(old('site_id', $equipmentFuel?->site_id) == $site->id)>{{ $site->project_code }} — {{ $site->project_name }}</option>@endforeach</select>@error('site_id')<small class="text-danger">{{ $message }}</small>@enderror</div>
    </div>
    <div class="form-row">
        <div class="form-group col-md-4"><label for="fuel_type">Fuel Type</label><select id="fuel_type" class="form-control" name="fuel_type" required>@foreach(['diesel' => 'Diesel','petrol' => 'Petrol','other' => 'Other'] as $value => $label)<option value="{{ $value }}" @selected(old('fuel_type', $equipmentFuel?->fuel_type) === $value)>{{ $label }}</option>@endforeach</select>@error('fuel_type')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="form-group col-md-4"><label for="quantity">Quantity</label><input id="quantity" class="form-control" type="number" step="0.001" min="0.001" name="quantity" value="{{ old('quantity', $equipmentFuel?->quantity) }}" required>@error('quantity')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="form-group col-md-4"><label for="unit">Unit</label><input id="unit" class="form-control" name="unit" maxlength="50" value="{{ old('unit', $equipmentFuel?->unit ?? 'Litre') }}" required>@error('unit')<small class="text-danger">{{ $message }}</small>@enderror</div>
    </div>
    <div class="form-row">
        <div class="form-group col-md-4"><label for="unit_price">Unit Price (BDT)</label><input id="unit_price" class="form-control" type="number" step="0.01" min="0" name="unit_price" value="{{ old('unit_price', $equipmentFuel?->unit_price) }}" required>@error('unit_price')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="form-group col-md-4"><label for="fuel_date">Fuel Date</label><input id="fuel_date" class="form-control" type="date" name="fuel_date" value="{{ old('fuel_date', $equipmentFuel?->fuel_date?->format('Y-m-d') ?? now()->toDateString()) }}" required>@error('fuel_date')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="form-group col-md-4"><label for="meter_reading">Meter Reading (if applicable)</label><input id="meter_reading" class="form-control" type="number" step="0.01" min="0" name="meter_reading" value="{{ old('meter_reading', $equipmentFuel?->meter_reading) }}">@error('meter_reading')<small class="text-danger">{{ $message }}</small>@enderror</div>
    </div>
    @if($equipmentFuel)<p class="text-muted">Calculated total: {{ number_format((float) $equipmentFuel->total_cost, 2) }} BDT (recalculated when saved)</p>@else<p class="text-muted">Total cost is calculated from quantity × unit price.</p>@endif
    <div class="form-group"><label for="notes">Notes</label><textarea id="notes" class="form-control" name="notes" rows="3">{{ old('notes', $equipmentFuel?->notes) }}</textarea>@error('notes')<small class="text-danger">{{ $message }}</small>@enderror</div>
    <button class="btn btn-primary">{{ $equipmentFuel ? 'Update Fuel Record' : 'Save Fuel Record' }}</button>
    <a href="{{ route('equipment-fuel.index') }}" class="btn btn-light">Cancel</a>
</form>
