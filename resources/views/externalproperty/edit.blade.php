@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
@php
    $detailRows = old('details', $externalProperty->details
        ->map(fn ($detail) => [
            'field_name' => $detail->field_name,
            'field_value' => $detail->field_value,
        ])
        ->all());
    $selectedCategory = old('category', $externalProperty->category);
@endphp
<div class="main-panel">
    <div class="content-wrapper">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Edit External Property</h4>
                <p class="card-description">Update property, location, and document information.</p>

                @if($errors->any())
                    <div class="alert alert-danger">
                        <strong>Please correct the following:</strong>
                        <ul class="mb-0 mt-2">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form class="forms-sample" method="POST" action="{{ route('external-properties.update', $externalProperty) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="details_submitted" value="1">

                    <h5 class="mb-3">Property Information</h5>
                    <hr>
                    <div class="form-group row">
                        <div class="col-md-4">
                            <label for="site_id">Site</label>
                            <select id="site_id" name="site_id" class="form-control" required>
                                <option value="">Select a site</option>
                                @foreach($sites as $site)
                                    <option value="{{ $site->id }}" {{ (string) old('site_id', $externalProperty->site_id) === (string) $site->id ? 'selected' : '' }}>
                                        {{ $site->project_code }} - {{ $site->project_name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('site_id')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="col-md-4">
                            <label for="property_code">Property Code</label>
                            <input id="property_code" type="text" name="property_code" class="form-control"
                                   value="{{ old('property_code', $externalProperty->property_code) }}" maxlength="50" required>
                            @error('property_code')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="col-md-4">
                            <label for="property_name">Property Name</label>
                            <input id="property_name" type="text" name="property_name" class="form-control"
                                   value="{{ old('property_name', $externalProperty->property_name) }}" maxlength="255" required>
                            @error('property_name')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                    </div>
                    <div class="form-group row">
                        <div class="col-md-4">
                            <label for="category">Category</label>
                            <select id="category" name="category" class="form-control" required>
                                <option value="">Select category</option>
                                @if(!in_array($selectedCategory, $categories, true))
                                    <option value="{{ $selectedCategory }}" selected>Current: {{ $selectedCategory }}</option>
                                @endif
                                @foreach($categories as $category)
                                    <option value="{{ $category }}" {{ $selectedCategory === $category ? 'selected' : '' }}>
                                        {{ $category }}
                                    </option>
                                @endforeach
                            </select>
                            @error('category')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="col-md-4">
                            <label for="location">Location</label>
                            <input id="location" type="text" name="location" class="form-control"
                                   value="{{ old('location', $externalProperty->location) }}" maxlength="255">
                            @error('location')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="col-md-4">
                            <label for="status">Status</label>
                            <select id="status" name="status" class="form-control" required>
                                <option value="1" {{ old('status', $externalProperty->status) == 1 ? 'selected' : '' }}>Active</option>
                                <option value="2" {{ old('status', $externalProperty->status) == 2 ? 'selected' : '' }}>Inactive</option>
                                <option value="3" {{ old('status', $externalProperty->status) == 3 ? 'selected' : '' }}>Pending</option>
                                <option value="4" {{ old('status', $externalProperty->status) == 4 ? 'selected' : '' }}>Blocked</option>
                            </select>
                            @error('status')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                    </div>

                    <h5 class="mb-3 mt-4">Property Measurements</h5>
                    <hr>
                    <div class="form-group row">
                        <div class="col-md-4">
                            <label for="area">Area</label>
                            <input id="area" type="number" name="area" class="form-control"
                                   value="{{ old('area', $externalProperty->area) }}" min="0" step="0.01" required>
                            @error('area')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="col-md-8">
                            <label for="area_unit">Area Unit</label>
                            <input id="area_unit" type="text" name="area_unit" class="form-control"
                                   value="{{ old('area_unit', $externalProperty->area_unit) }}" maxlength="30" required>
                            @error('area_unit')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                    </div>
                    <div class="form-group row">
                        <div class="col-md-4">
                            <label for="length">Length</label>
                            <input id="length" type="number" name="length" class="form-control"
                                   value="{{ old('length', $externalProperty->length) }}" min="0" step="0.01">
                            @error('length')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="col-md-4">
                            <label for="width">Width</label>
                            <input id="width" type="number" name="width" class="form-control"
                                   value="{{ old('width', $externalProperty->width) }}" min="0" step="0.01">
                            @error('width')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="col-md-4">
                            <label for="dimension_unit">Length / Width Unit</label>
                            <select id="dimension_unit" name="dimension_unit" class="form-control" required>
                                <option value="ft" {{ old('dimension_unit', $externalProperty->dimension_unit ?? 'ft') === 'ft' ? 'selected' : '' }}>Feet (ft)</option>
                                <option value="m" {{ old('dimension_unit', $externalProperty->dimension_unit ?? 'ft') === 'm' ? 'selected' : '' }}>Meters (m)</option>
                            </select>
                            @error('dimension_unit')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="3">{{ old('description', $externalProperty->description) }}</textarea>
                        @error('description')<small class="text-danger">{{ $message }}</small>@enderror
                    </div>

                    <h5 class="mb-3 mt-4">Additional Details</h5>
                    <hr>
                    <div id="property-details">
                        @foreach($detailRows as $index => $detail)
                            <div class="form-row align-items-end external-property-detail-row" data-index="{{ $index }}">
                                <div class="form-group col-md-5">
                                    <label>Field Name</label>
                                    <input type="text" name="details[{{ $index }}][field_name]" class="form-control"
                                           value="{{ $detail['field_name'] ?? '' }}" maxlength="100" required>
                                </div>
                                <div class="form-group col-md-5">
                                    <label>Field Value</label>
                                    <input type="text" name="details[{{ $index }}][field_value]" class="form-control"
                                           value="{{ $detail['field_value'] ?? '' }}">
                                </div>
                                <div class="form-group col-md-2">
                                    <button type="button" class="btn btn-outline-danger remove-property-detail">Remove</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <button id="add-property-detail" type="button" class="btn btn-light mb-3">
                        <i class="ti-plus"></i> Add Detail
                    </button>

                    <h5 class="mb-3 mt-4">Property Document</h5>
                    <hr>
                    <div class="form-group row">
                        <div class="col-md-6">
                            <label for="document_title">Document Title (Optional)</label>
                            <input id="document_title" type="text" name="document_title" class="form-control"
                                   value="{{ old('document_title', $externalProperty->document_title) }}" maxlength="255">
                            @error('document_title')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="document_type">Document Type (Optional)</label>
                            <input id="document_type" type="text" name="document_type" class="form-control"
                                   value="{{ old('document_type', $externalProperty->document_type) }}" maxlength="50">
                            @error('document_type')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="document">Replace Document (optional)</label>
                        <input id="document" type="file" name="document" class="form-control-file"
                               accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
                        @if($externalProperty->file_path)
                            <small class="form-text">
                                Current file:
                                <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($externalProperty->file_path) }}"
                                   target="_blank" rel="noopener noreferrer">{{ basename($externalProperty->file_path) }}</a>
                            </small>
                        @endif
                        <small class="form-text text-muted">Accepted: JPG, PNG, PDF, DOC, DOCX. Maximum 5 MB.</small>
                        @error('document')<small class="text-danger">{{ $message }}</small>@enderror
                    </div>

                    <hr>
                    <button type="submit" class="btn btn-primary mr-2">
                        <i class="ti-pencil"></i> Update External Property
                    </button>
                    <a href="{{ route('external-properties.show', $externalProperty) }}" class="btn btn-light">
                        <i class="ti-arrow-left"></i> Cancel
                    </a>
                </form>
            </div>
        </div>
    </div>

<script>
    (() => {
        const container = document.getElementById('property-details');
        const addButton = document.getElementById('add-property-detail');
        let nextIndex = Array.from(container.querySelectorAll('[data-index]'))
            .reduce((highest, row) => Math.max(highest, Number(row.dataset.index)), -1) + 1;

        addButton.addEventListener('click', () => {
            const row = document.createElement('div');
            row.className = 'form-row align-items-end external-property-detail-row';
            row.dataset.index = nextIndex;
            row.innerHTML = `
                <div class="form-group col-md-5">
                    <label>Field Name</label>
                    <input type="text" name="details[${nextIndex}][field_name]" class="form-control" maxlength="100" required>
                </div>
                <div class="form-group col-md-5">
                    <label>Field Value</label>
                    <input type="text" name="details[${nextIndex}][field_value]" class="form-control">
                </div>
                <div class="form-group col-md-2">
                    <button type="button" class="btn btn-outline-danger remove-property-detail">Remove</button>
                </div>`;
            container.appendChild(row);
            nextIndex += 1;
        });

        container.addEventListener('click', (event) => {
            const button = event.target.closest('.remove-property-detail');
            if (button) {
                button.closest('.external-property-detail-row').remove();
            }
        });
    })();
</script>
@include('layouts.partials.footer')