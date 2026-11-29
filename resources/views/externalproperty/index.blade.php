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
        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                    <div>
                        <h4 class="card-title mb-1">External Properties</h4>
                        <p class="card-description mb-0">Manage properties located outside your project sites.</p>
                    </div>
                    @can('externalproperty-create')
                        <a href="{{ route('external-properties.create') }}" class="btn btn-primary">
                            <i class="ti-plus"></i> Add External Property
                        </a>
                    @endcan
                </div>

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Property Code</th>
                                <th>Property Name</th>
                                <th>Site</th>
                                <th>Category</th>
                                <th>Area</th>
                                <th>Location</th>
                                <th>Status</th>
                                <th>Document</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($externalProperties as $externalProperty)
                                <tr>
                                    <td>{{ $externalProperty->property_code }}</td>
                                    <td>{{ $externalProperty->property_name }}</td>
                                    <td>
                                        @if($externalProperty->site)
                                            <a href="{{ route('sites.show', $externalProperty->site) }}">
                                                {{ $externalProperty->site->project_name }}
                                            </a>
                                        @else
                                            N/A
                                        @endif
                                    </td>
                                    <td>{{ $externalProperty->category }}</td>
                                    <td>{{ number_format((float) $externalProperty->area, 2) }} {{ $externalProperty->area_unit }}</td>
                                    <td>{{ $externalProperty->location ?: 'N/A' }}</td>
                                    <td>
                                        <span class="badge badge-{{ $statusColors[$externalProperty->status] ?? 'secondary' }}">
                                            {{ $propertyStatuses[$externalProperty->status] ?? 'Unknown' }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($externalProperty->file_path)
                                            <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($externalProperty->file_path) }}"
                                               target="_blank" rel="noopener noreferrer">
                                                {{ $externalProperty->document_title }}
                                            </a>
                                        @else
                                            N/A
                                        @endif
                                    </td>
                                    <td>
                                        <div class="dropdown">
                                            <button class="btn btn-light btn-sm" type="button" data-toggle="dropdown"
                                                    aria-haspopup="true" aria-expanded="false"
                                                    aria-label="Actions for {{ $externalProperty->property_name }}">
                                                <i class="ti-more-alt"></i>
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-right">
                                                @can('externalproperty-view')
                                                    <a href="{{ route('external-properties.show', $externalProperty) }}" class="dropdown-item">
                                                        <i class="ti-eye mr-2"></i> View
                                                    </a>
                                                @endcan
                                                @can('externalproperty-edit')
                                                    <a href="{{ route('external-properties.edit', $externalProperty) }}" class="dropdown-item">
                                                        <i class="ti-pencil mr-2"></i> Edit
                                                    </a>
                                                @endcan
                                                @can('externalproperty-delete')
                                                    <form action="{{ route('external-properties.destroy', $externalProperty) }}"
                                                          method="POST" onsubmit="return confirm('Delete this external property?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="dropdown-item text-danger">
                                                            <i class="ti-trash mr-2"></i> Delete
                                                        </button>
                                                    </form>
                                                @endcan
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center">No external properties found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3 d-flex justify-content-center">
                    {{ $externalProperties->links() }}
                </div>
            </div>
        </div>
    </div>
@include('layouts.partials.footer')