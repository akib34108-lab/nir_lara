@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
@php
    $propertyStatuses = [
        1 => 'Active',
        2 => 'Inactive',
        3 => 'Pending',
        4 => 'Blocked',
    ];
    $statusColors = [
        1 => 'success',
        2 => 'secondary',
        3 => 'warning',
        4 => 'danger',
    ];
    $fileExtension = strtolower(pathinfo($externalProperty->file_path, PATHINFO_EXTENSION));
    $fileUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($externalProperty->file_path);
@endphp
<div class="main-panel">
    <div class="content-wrapper">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        <div class="row mb-4 align-items-center">
            <div class="col-md-8">
                <div class="d-flex align-items-center flex-wrap">
                    <h3 class="mb-1 mr-3">{{ $externalProperty->property_name }}</h3>
                    <span class="badge badge-primary mr-2">{{ $externalProperty->property_code }}</span>
                    <span class="badge badge-{{ $statusColors[$externalProperty->status] ?? 'secondary' }}">
                        {{ $propertyStatuses[$externalProperty->status] ?? 'Unknown' }}
                    </span>
                </div>
                <p class="text-muted mt-2 mb-0">
                    {{ $externalProperty->site?->project_name ?? 'Site unavailable' }}
                    @if($externalProperty->category)
                        &middot; {{ $externalProperty->category }}
                    @endif
                </p>
            </div>
            <div class="col-md-4 d-flex justify-content-md-end mt-3 mt-md-0">
                <a href="{{ route('external-properties.index') }}" class="btn btn-light mr-2">
                    <i class="ti-arrow-left"></i> Back
                </a>
                @can('externalproperty-edit')
                    <a href="{{ route('external-properties.edit', $externalProperty) }}" class="btn btn-primary">
                        <i class="ti-pencil"></i> Edit
                    </a>
                @endcan
            </div>
        </div>

        <div class="row">
            <div class="col-lg-7">
                <div class="card grid-margin">
                    <div class="card-body">
                        <h4 class="card-title"><i class="ti-info-alt mr-2"></i>Property Information</h4>
                        <div class="table-responsive">
                            <table class="table table-borderless">
                                <tbody>
                                    <tr><th>Property Code</th><td>{{ $externalProperty->property_code }}</td></tr>
                                    <tr><th>Property Name</th><td>{{ $externalProperty->property_name }}</td></tr>
                                    <tr><th>Category</th><td>{{ $externalProperty->category }}</td></tr>
                                    <tr><th>Location</th><td>{{ $externalProperty->location ?: 'N/A' }}</td></tr>
                                    <tr><th>Area</th><td>{{ number_format((float) $externalProperty->area, 2) }} {{ $externalProperty->area_unit }}</td></tr>
                                    <tr>
                                        <th>Dimensions</th>
                                        <td>
                                            {{ $externalProperty->length !== null ? $externalProperty->length : 'N/A' }}
                                            &times;
                                            {{ $externalProperty->width !== null ? $externalProperty->width : 'N/A' }}
                                            {{ $externalProperty->dimension_unit ? ' ' . $externalProperty->dimension_unit : '' }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Status</th>
                                        <td>
                                            <span class="badge badge-{{ $statusColors[$externalProperty->status] ?? 'secondary' }}">
                                                {{ $propertyStatuses[$externalProperty->status] ?? 'Unknown' }}
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <h5 class="card-title mt-4">Description</h5>
                        <div class="border rounded p-3">
                            @if($externalProperty->description)
                                {!! nl2br(e($externalProperty->description)) !!}
                            @else
                                <span class="text-muted">No description available.</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="card grid-margin">
                    <div class="card-body">
                        <h4 class="card-title"><i class="ti-map-alt mr-2"></i>Site Information</h4>
                        @if($externalProperty->site)
                            <div class="table-responsive">
                                <table class="table table-borderless">
                                    <tbody>
                                        <tr>
                                            <th>Site Name</th>
                                            <td><a href="{{ route('sites.show', $externalProperty->site) }}">{{ $externalProperty->site->project_name }}</a></td>
                                        </tr>
                                        <tr><th>Site Code</th><td>{{ $externalProperty->site->project_code }}</td></tr>
                                        <tr><th>Address</th><td>{{ $externalProperty->site->address ?: 'N/A' }}</td></tr>
                                        <tr><th>Area / City</th><td>{{ collect([$externalProperty->site->area, $externalProperty->site->city])->filter()->implode(', ') ?: 'N/A' }}</td></tr>
                                        <tr><th>District / Division</th><td>{{ collect([$externalProperty->site->district, $externalProperty->site->division])->filter()->implode(', ') ?: 'N/A' }}</td></tr>
                                        <tr><th>Country</th><td>{{ $externalProperty->site->country ?: 'N/A' }}</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-muted mb-0">Site information is unavailable.</p>
                        @endif
                    </div>
                </div>

                <div class="card grid-margin">
                    <div class="card-body">
                        <h4 class="card-title"><i class="ti-list mr-2"></i>Additional Details</h4>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>Field</th><th>Value</th></tr></thead>
                                <tbody>
                                    @forelse($externalProperty->details as $detail)
                                        <tr>
                                            <td>{{ $detail->field_name }}</td>
                                            <td>{{ $detail->field_value ?: 'N/A' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="2" class="text-center">No additional details added.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card grid-margin">
                    <div class="card-body">
                        <h4 class="card-title"><i class="ti-time mr-2"></i>Record Information</h4>
                        <div class="table-responsive">
                            <table class="table table-borderless mb-0">
                                <tbody>
                                    <tr><th>Created By</th><td>{{ $externalProperty->creator?->name ?? 'N/A' }}</td></tr>
                                    <tr><th>Created At</th><td>{{ $externalProperty->created_at?->format('d M Y, h:i A') ?? 'N/A' }}</td></tr>
                                    <tr><th>Updated By</th><td>{{ $externalProperty->updater?->name ?? 'N/A' }}</td></tr>
                                    <tr><th>Last Updated</th><td>{{ $externalProperty->updated_at?->format('d M Y, h:i A') ?? 'N/A' }}</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card grid-margin">
                    <div class="card-body">
                        <h4 class="card-title"><i class="ti-file mr-2"></i>Property Document</h4>
                        <p><strong>Title:</strong> {{ $externalProperty->document_title }}</p>
                        <p><strong>Type:</strong> {{ $externalProperty->document_type }}</p>
                        <p class="mb-3"><strong>File:</strong> {{ basename($externalProperty->file_path) }}</p>

                        @if($fileExtension === 'pdf')
                            <iframe src="{{ $fileUrl }}" title="{{ $externalProperty->document_title }}"
                                    class="w-100 border rounded" style="height: 600px;"></iframe>
                        @elseif(in_array($fileExtension, ['jpg', 'jpeg', 'png'], true))
                            <img src="{{ $fileUrl }}" alt="{{ $externalProperty->document_title }}" class="img-fluid border rounded">
                        @else
                            <div class="alert alert-info">Preview is not available for this document type.</div>
                        @endif

                        <a href="{{ $fileUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary mt-3">
                            <i class="ti-download"></i> Open / Download Document
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@include('layouts.partials.footer')