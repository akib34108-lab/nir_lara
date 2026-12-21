<form method="POST" action="{{ $category ? route('equipment-categories.update', $category) : route('equipment-categories.store') }}">
    @csrf
    @if($category) @method('PUT') @endif
    <div class="form-group">
        <label for="category_code">Category Code (optional)</label>
        <input id="category_code" class="form-control" name="category_code" maxlength="50" value="{{ old('category_code', $category?->category_code) }}">
        @error('category_code')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="form-group">
        <label for="name">Category Name</label>
        <input id="name" class="form-control" name="name" maxlength="255" value="{{ old('name', $category?->name) }}" required>
        @error('name')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="form-group">
        <label for="description">Description</label>
        <textarea id="description" class="form-control" name="description" rows="3">{{ old('description', $category?->description) }}</textarea>
        @error('description')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="form-group">
        <label for="status">Status</label>
        <select id="status" class="form-control" name="status" required>
            <option value="active" @selected(old('status', $category?->status ?? 'active') === 'active')>Active</option>
            <option value="inactive" @selected(old('status', $category?->status) === 'inactive')>Inactive</option>
        </select>
        @error('status')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <button class="btn btn-primary">{{ $category ? 'Update Category' : 'Save Category' }}</button>
    <a href="{{ route('equipment-categories.index') }}" class="btn btn-light">Cancel</a>
</form>
