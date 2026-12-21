<form method="POST" enctype="multipart/form-data" action="{{ $equipment ? route('equipment.update', $equipment) : route('equipment.store') }}">
    @csrf
    @if($equipment) @method('PUT') @endif
    @if($equipment)
        <div class="form-group"><label>Equipment Code</label><input class="form-control" value="{{ $equipment->equipment_code }}" readonly></div>
    @endif
    <div class="form-row">
        <div class="form-group col-md-6">
            <label for="name">Equipment Name</label>
            <input id="name" class="form-control" name="name" value="{{ old('name', $equipment?->name) }}" required>
            @error('name')<small class="text-danger">{{ $message }}</small>@enderror
        </div>
        <div class="form-group col-md-6">
            <label for="equipment_category_id">Category</label>
            <select id="equipment_category_id" class="form-control" name="equipment_category_id" required>
                <option value="">Select category</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('equipment_category_id', $equipment?->equipment_category_id) == $category->id)>{{ $category->name }}{{ $category->status !== 'active' ? ' (inactive)' : '' }}</option>
                @endforeach
            </select>
            @error('equipment_category_id')<small class="text-danger">{{ $message }}</small>@enderror
        </div>
    </div>
    <div class="form-row">
        <div class="form-group col-md-4"><label for="brand">Brand</label><input id="brand" class="form-control" name="brand" value="{{ old('brand', $equipment?->brand) }}">@error('brand')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="form-group col-md-4"><label for="model">Model</label><input id="model" class="form-control" name="model" value="{{ old('model', $equipment?->model) }}">@error('model')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="form-group col-md-4"><label for="serial_number">Serial Number</label><input id="serial_number" class="form-control" name="serial_number" value="{{ old('serial_number', $equipment?->serial_number) }}">@error('serial_number')<small class="text-danger">{{ $message }}</small>@enderror</div>
    </div>
    <div class="form-row">
        <div class="form-group col-md-4"><label for="purchase_date">Purchase Date</label><input id="purchase_date" class="form-control" type="date" name="purchase_date" value="{{ old('purchase_date', $equipment?->purchase_date?->format('Y-m-d')) }}">@error('purchase_date')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="form-group col-md-4"><label for="purchase_price">Purchase Price (BDT)</label><input id="purchase_price" class="form-control" type="number" step="0.01" min="0" name="purchase_price" value="{{ old('purchase_price', $equipment?->purchase_price) }}">@error('purchase_price')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="form-group col-md-4">
            <label for="meter_type">Meter Type</label>
            <select id="meter_type" class="form-control" name="meter_type" required>
                <option value="none" @selected(old('meter_type', $equipment?->meter_type ?? 'none') === 'none')>No meter</option>
                <option value="operating_hours" @selected(old('meter_type', $equipment?->meter_type) === 'operating_hours')>Operating hours</option>
                <option value="odometer_km" @selected(old('meter_type', $equipment?->meter_type) === 'odometer_km')>Odometer (km)</option>
            </select>
            @error('meter_type')<small class="text-danger">{{ $message }}</small>@enderror
        </div>
    </div>
    <div class="form-row">
        <div class="form-group col-md-6">
            <label for="operational_status">Operational Condition</label>
            <select id="operational_status" class="form-control" name="operational_status" required>
                <option value="available" @selected(old('operational_status', $equipment?->operational_status ?? 'available') === 'available')>Available</option>
                <option value="out_of_service" @selected(old('operational_status', $equipment?->operational_status) === 'out_of_service')>Out of Service</option>
                <option value="retired" @selected(old('operational_status', $equipment?->operational_status) === 'retired')>Retired</option>
            </select>
            @error('operational_status')<small class="text-danger">{{ $message }}</small>@enderror
        </div>
        <div class="form-group col-md-6">
            <label for="image">Equipment Image (optional)</label>
            <input id="image" class="form-control-file" type="file" name="image" accept="image/*">
            @if($equipment?->image_path)<div class="mt-2"><img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($equipment->image_path) }}" alt="{{ $equipment->name }}" style="max-height:100px"></div>@endif
            @error('image')<small class="text-danger">{{ $message }}</small>@enderror
        </div>
    </div>
    <div class="form-group"><label for="description">Description</label><textarea id="description" class="form-control" name="description" rows="3">{{ old('description', $equipment?->description) }}</textarea>@error('description')<small class="text-danger">{{ $message }}</small>@enderror</div>
    <button class="btn btn-primary">{{ $equipment ? 'Update Equipment' : 'Save Equipment' }}</button>
    <a href="{{ route('equipment.index') }}" class="btn btn-light">Cancel</a>
</form>
