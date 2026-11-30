@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="main-panel">
    <div class="content-wrapper">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Add External Properties</h4>
                <p class="card-description">Choose a site, then enter one or more properties. You can add up to 20 properties per submission.</p>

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

                <form class="forms-sample" method="POST" action="{{ route('external-properties.store') }}" enctype="multipart/form-data">
                    @csrf

                    <h5 class="mb-3">Shared Site</h5>
                    <hr>
                    <div class="form-group">
                        <label for="site_id">Site</label>
                        <select id="site_id" name="site_id" class="form-control" required>
                            <option value="">Select a site</option>
                            @foreach($sites as $site)
                                <option value="{{ $site->id }}" {{ (string) old('site_id') === (string) $site->id ? 'selected' : '' }}>
                                    {{ $site->project_code }} - {{ $site->project_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('site_id')<small class="text-danger">{{ $message }}</small>@enderror
                    </div>

                    <div class="d-flex justify-content-between align-items-center flex-wrap mt-4 mb-3">
                        <div>
                            <h5 class="mb-1">Property Information</h5>
                            <small class="text-muted">Each property is saved as a separate record.</small>
                        </div>
                        <button id="add-property" type="button" class="btn btn-outline-primary mt-2 mt-md-0">
                            <i class="ti-plus"></i> Add Another Property
                        </button>
                    </div>
                    <hr>

                    <div id="properties-container">
                        @foreach(old('properties', [[]]) as $index => $property)
                            @php
                                $propertyDetails = $property['details'] ?? [];
                                $nextDetailIndex = empty($propertyDetails)
                                    ? 0
                                    : max(array_map('intval', array_keys($propertyDetails))) + 1;
                            @endphp
                            <div class="card border mb-4 external-property-card" data-property-index="{{ $index }}">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0 property-heading">Property {{ $loop->iteration }}</h5>
                                    <button type="button" class="btn btn-sm btn-outline-danger remove-property">
                                        <i class="ti-trash"></i> Remove Property
                                    </button>
                                </div>
                                <div class="card-body">
                                    <div class="form-row">
                                        <div class="form-group col-md-4">
                                            <label>Property Code</label>
                                            <input type="text" name="properties[{{ $index }}][property_code]" class="form-control"
                                                   value="{{ $property['property_code'] ?? '' }}" maxlength="50" required>
                                        </div>
                                        <div class="form-group col-md-4">
                                            <label>Property Name</label>
                                            <input type="text" name="properties[{{ $index }}][property_name]" class="form-control"
                                                   value="{{ $property['property_name'] ?? '' }}" maxlength="255" required>
                                        </div>
                                        <div class="form-group col-md-4">
                                            <label>Category</label>
                                            <select name="properties[{{ $index }}][category]" class="form-control" required>
                                                <option value="">Select category</option>
                                                @foreach($categories as $category)
                                                    <option value="{{ $category }}" {{ ($property['category'] ?? '') === $category ? 'selected' : '' }}>
                                                        {{ $category }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div class="form-row">
                                        <div class="form-group col-md-4">
                                            <label>Location</label>
                                            <input type="text" name="properties[{{ $index }}][location]" class="form-control"
                                                   value="{{ $property['location'] ?? '' }}" maxlength="255"
                                                   placeholder="Ex: North Side of Building">
                                        </div>
                                        <div class="form-group col-md-4">
                                            <label>Status</label>
                                            <select name="properties[{{ $index }}][status]" class="form-control" required>
                                                <option value="1" {{ ($property['status'] ?? 1) == 1 ? 'selected' : '' }}>Active</option>
                                                <option value="2" {{ ($property['status'] ?? '') == 2 ? 'selected' : '' }}>Inactive</option>
                                                <option value="3" {{ ($property['status'] ?? '') == 3 ? 'selected' : '' }}>Pending</option>
                                                <option value="4" {{ ($property['status'] ?? '') == 4 ? 'selected' : '' }}>Blocked</option>
                                            </select>
                                        </div>
                                        <div class="form-group col-md-4">
                                            <label>Area Unit</label>
                                            <input type="text" name="properties[{{ $index }}][area_unit]" class="form-control"
                                                   value="{{ $property['area_unit'] ?? 'katha' }}" maxlength="30" required>
                                        </div>
                                    </div>

                                    <div class="form-row">
                                        <div class="form-group col-md-3">
                                            <label>Area</label>
                                            <input type="number" name="properties[{{ $index }}][area]" class="form-control"
                                                   value="{{ $property['area'] ?? '' }}" min="0" max="99999999.99" step="0.01" required>
                                        </div>
                                        <div class="form-group col-md-3">
                                            <label>Length</label>
                                            <input type="number" name="properties[{{ $index }}][length]" class="form-control"
                                                   value="{{ $property['length'] ?? '' }}" min="0" max="99999999.99" step="0.01">
                                        </div>
                                        <div class="form-group col-md-3">
                                            <label>Width</label>
                                            <input type="number" name="properties[{{ $index }}][width]" class="form-control"
                                                   value="{{ $property['width'] ?? '' }}" min="0" max="99999999.99" step="0.01">
                                        </div>
                                        <div class="form-group col-md-3">
                                            <label>Length / Width Unit</label>
                                            <select name="properties[{{ $index }}][dimension_unit]" class="form-control" required>
                                                <option value="ft" {{ ($property['dimension_unit'] ?? 'ft') === 'ft' ? 'selected' : '' }}>Feet (ft)</option>
                                                <option value="m" {{ ($property['dimension_unit'] ?? 'ft') === 'm' ? 'selected' : '' }}>Meters (m)</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label>Description</label>
                                        <textarea name="properties[{{ $index }}][description]" class="form-control" rows="3">{{ $property['description'] ?? '' }}</textarea>
                                    </div>

                                    <h6 class="mb-3 mt-4">Additional Details</h6>
                                    <div class="property-details" data-next-detail-index="{{ $nextDetailIndex }}">
                                        @foreach($propertyDetails as $detailIndex => $detail)
                                            <div class="form-row align-items-end external-property-detail-row" data-index="{{ $detailIndex }}">
                                                <div class="form-group col-md-5">
                                                    <label>Field Name</label>
                                                    <input type="text" name="properties[{{ $index }}][details][{{ $detailIndex }}][field_name]"
                                                           class="form-control" value="{{ $detail['field_name'] ?? '' }}"
                                                           placeholder="Ex: Garden Type or Tree Count" maxlength="100" required>
                                                </div>
                                                <div class="form-group col-md-5">
                                                    <label>Field Value</label>
                                                    <input type="text" name="properties[{{ $index }}][details][{{ $detailIndex }}][field_value]"
                                                           class="form-control" value="{{ $detail['field_value'] ?? '' }}"
                                                           placeholder="Ex: Landscape Garden or 25">
                                                </div>
                                                <div class="form-group col-md-2">
                                                    <button type="button" class="btn btn-outline-danger remove-property-detail">Remove</button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                    <button type="button" class="btn btn-light btn-sm add-property-detail mb-3">
                                        <i class="ti-plus"></i> Add Detail
                                    </button>

                                    <h6 class="mb-3 mt-3">Property Document</h6>
                                    <div class="form-row">
                                        <div class="form-group col-md-6">
                                            <label>Document Title (Optional)</label>
                                            <input type="text" name="properties[{{ $index }}][document_title]" class="form-control"
                                                   value="{{ $property['document_title'] ?? '' }}" maxlength="255">
                                        </div>
                                        <div class="form-group col-md-6">
                                            <label>Document Type (Optional)</label>
                                            <input type="text" name="properties[{{ $index }}][document_type]" class="form-control"
                                                   value="{{ $property['document_type'] ?? '' }}" maxlength="50">
                                        </div>
                                    </div>
                                    <div class="form-group mb-0">
                                        <label>Upload Document (Optional)</label>
                                        <input type="file" name="properties[{{ $index }}][document]" class="form-control-file"
                                               accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
                                        <small class="form-text text-muted">Accepted: JPG, PNG, PDF, DOC, DOCX. Maximum 5 MB per property.</small>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <hr>
                    <button type="submit" class="btn btn-primary mr-2">
                        <i class="ti-save"></i> Save Properties
                    </button>
                    <a href="{{ route('external-properties.index') }}" class="btn btn-light">
                        <i class="ti-arrow-left"></i> Cancel
                    </a>
                </form>
            </div>
        </div>
    </div>

<script>
    (() => {
        const categories = @json($categories);
        const container = document.getElementById('properties-container');
        const addPropertyButton = document.getElementById('add-property');
        let nextPropertyIndex = Array.from(container.querySelectorAll('.external-property-card'))
            .reduce((highest, card) => Math.max(highest, Number(card.dataset.propertyIndex)), -1) + 1;

        const updatePropertyControls = () => {
            const cards = Array.from(container.querySelectorAll('.external-property-card'));
            cards.forEach((card, index) => {
                card.querySelector('.property-heading').textContent = `Property ${index + 1}`;
                card.querySelector('.remove-property').disabled = cards.length === 1;
            });
            addPropertyButton.disabled = cards.length >= 20;
        };

        const addDetailRow = (propertyCard) => {
            const detailsContainer = propertyCard.querySelector('.property-details');
            const detailIndex = Number(detailsContainer.dataset.nextDetailIndex || 0);
            const propertyIndex = propertyCard.dataset.propertyIndex;
            const row = document.createElement('div');
            row.className = 'form-row align-items-end external-property-detail-row';
            row.dataset.index = detailIndex;
            row.innerHTML = `
                <div class="form-group col-md-5">
                    <label>Field Name</label>
                    <input type="text" name="properties[${propertyIndex}][details][${detailIndex}][field_name]"
                           class="form-control" maxlength="100" required>
                </div>
                <div class="form-group col-md-5">
                    <label>Field Value</label>
                    <input type="text" name="properties[${propertyIndex}][details][${detailIndex}][field_value]"
                           class="form-control">
                </div>
                <div class="form-group col-md-2">
                    <button type="button" class="btn btn-outline-danger remove-property-detail">Remove</button>
                </div>`;
            detailsContainer.appendChild(row);
            detailsContainer.dataset.nextDetailIndex = detailIndex + 1;
        };

        addPropertyButton.addEventListener('click', () => {
            if (container.querySelectorAll('.external-property-card').length >= 20) {
                return;
            }

            const propertyIndex = nextPropertyIndex++;
            const card = document.createElement('div');
            card.className = 'card border mb-4 external-property-card';
            card.dataset.propertyIndex = propertyIndex;
            card.innerHTML = `
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 property-heading"></h5>
                    <button type="button" class="btn btn-sm btn-outline-danger remove-property">
                        <i class="ti-trash"></i> Remove Property
                    </button>
                </div>
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label>Property Code</label>
                            <input type="text" name="properties[${propertyIndex}][property_code]" class="form-control" maxlength="50" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label>Property Name</label>
                            <input type="text" name="properties[${propertyIndex}][property_name]" class="form-control" maxlength="255" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label>Category</label>
                            <select name="properties[${propertyIndex}][category]" class="form-control" required>
                                <option value="">Select category</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label>Location</label>
                            <input type="text" name="properties[${propertyIndex}][location]" class="form-control" maxlength="255"
                                   placeholder="Ex: North Side of Building">
                        </div>
                        <div class="form-group col-md-4">
                            <label>Status</label>
                            <select name="properties[${propertyIndex}][status]" class="form-control" required>
                                <option value="1">Active</option>
                                <option value="2">Inactive</option>
                                <option value="3">Pending</option>
                                <option value="4">Blocked</option>
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label>Area Unit</label>
                            <input type="text" name="properties[${propertyIndex}][area_unit]" class="form-control" value="katha" maxlength="30" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-3">
                            <label>Area</label>
                            <input type="number" name="properties[${propertyIndex}][area]" class="form-control" min="0" max="99999999.99" step="0.01" required>
                        </div>
                        <div class="form-group col-md-3">
                            <label>Length</label>
                            <input type="number" name="properties[${propertyIndex}][length]" class="form-control" min="0" max="99999999.99" step="0.01">
                        </div>
                        <div class="form-group col-md-3">
                            <label>Width</label>
                            <input type="number" name="properties[${propertyIndex}][width]" class="form-control" min="0" max="99999999.99" step="0.01">
                        </div>
                        <div class="form-group col-md-3">
                            <label>Length / Width Unit</label>
                            <select name="properties[${propertyIndex}][dimension_unit]" class="form-control" required>
                                <option value="ft" selected>Feet (ft)</option>
                                <option value="m">Meters (m)</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="properties[${propertyIndex}][description]" class="form-control" rows="3"></textarea>
                    </div>
                    <h6 class="mb-3 mt-4">Additional Details</h6>
                    <div class="property-details" data-next-detail-index="0"></div>
                    <button type="button" class="btn btn-light btn-sm add-property-detail mb-3">
                        <i class="ti-plus"></i> Add Detail
                    </button>
                    <h6 class="mb-3 mt-3">Property Document</h6>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Document Title (Optional)</label>
                            <input type="text" name="properties[${propertyIndex}][document_title]" class="form-control" maxlength="255">
                        </div>
                        <div class="form-group col-md-6">
                            <label>Document Type (Optional)</label>
                            <input type="text" name="properties[${propertyIndex}][document_type]" class="form-control" maxlength="50">
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label>Upload Document (Optional)</label>
                        <input type="file" name="properties[${propertyIndex}][document]" class="form-control-file"
                               accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
                        <small class="form-text text-muted">Accepted: JPG, PNG, PDF, DOC, DOCX. Maximum 5 MB per property.</small>
                    </div>
                </div>`;

            const categorySelect = card.querySelector(`select[name="properties[${propertyIndex}][category]"]`);
            categories.forEach((category) => {
                const option = document.createElement('option');
                option.value = category;
                option.textContent = category;
                categorySelect.appendChild(option);
            });

            container.appendChild(card);
            updatePropertyControls();
            card.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });

        container.addEventListener('click', (event) => {
            const removePropertyButton = event.target.closest('.remove-property');
            if (removePropertyButton) {
                if (container.querySelectorAll('.external-property-card').length > 1) {
                    removePropertyButton.closest('.external-property-card').remove();
                    updatePropertyControls();
                }
                return;
            }

            const addDetailButton = event.target.closest('.add-property-detail');
            if (addDetailButton) {
                addDetailRow(addDetailButton.closest('.external-property-card'));
                return;
            }

            const removeDetailButton = event.target.closest('.remove-property-detail');
            if (removeDetailButton) {
                removeDetailButton.closest('.external-property-detail-row').remove();
            }
        });

        updatePropertyControls();
    })();
</script>
@include('layouts.partials.footer')
