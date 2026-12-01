@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="main-panel">
    <div class="content-wrapper">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
        @endif

        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                    <h4 class="card-title mb-0">Amenities &amp; Facilities</h4>

                    <div class="d-flex align-items-center flex-wrap">

                        <form action="{{ route('amenities.index') }}"
                            method="GET"
                            id="amenitySearchForm"
                            class="d-flex align-items-center mb-0">

                            {{-- Search --}}
                            <div class="mr-2">
                                <input type="text"
                                    name="search"
                                    id="search"
                                    value="{{ request('search') }}"
                                    class="form-control"
                                    placeholder="Search amenity..."
                                    style="width: 220px;">
                            </div>

                            {{-- Category --}}
                            <div class="mr-2">
                                <select name="category"
                                        id="category"
                                        class="form-control"
                                        style="width: 180px;">
                                    <option value="">All Categories</option>

                                    @foreach($categories as $value => $label)
                                        <option value="{{ $value }}"
                                            {{ request('category') == $value ? 'selected' : '' }}>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                        </form>

                        {{-- Add Amenity --}}
                        @can('amenities-create')
                            <a href="{{ route('amenities.create') }}" class="btn btn-primary">
                                <i class="ti-plus"></i> Add Amenity
                            </a>
                        @endcan

                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Buildings</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($amenities as $amenity)
                                <tr>
                                    <td>
                                        @if($amenity->icon)<i class="{{ $amenity->icon }} mr-2"></i>@endif
                                        {{ $amenity->name }}
                                    </td>
                                    <td>{{ $amenity->category }}</td>
                                    <td>{{ $amenity->buildings_count }}</td>
                                    <td><span class="badge badge-{{ $amenity->statusBadgeColor() }}">{{ $amenity->statusLabel() }}</span></td>
                                    <td>
                                        <div class="dropdown">
                                            <button class="btn btn-light btn-sm" type="button" data-toggle="dropdown"
                                                    aria-haspopup="true" aria-expanded="false"
                                                    aria-label="Actions for {{ $amenity->name }}">
                                                <i class="ti-more-alt"></i>
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-right">
                                                @can('amenities-view')
                                                    <a href="{{ route('amenities.show', $amenity) }}" class="dropdown-item"><i class="ti-eye mr-2"></i> View</a>
                                                @endcan
                                                @can('amenities-edit')
                                                    <a href="{{ route('amenities.edit', $amenity) }}" class="dropdown-item"><i class="ti-pencil mr-2"></i> Edit</a>
                                                @endcan
                                                @can('amenities-delete')
                                                    <button type="button" class="dropdown-item text-danger"
                                                            data-toggle="modal" data-target="#deleteAmenityModal{{ $amenity->id }}">
                                                        <i class="ti-trash mr-2"></i> Delete
                                                    </button>
                                                @endcan
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center">No amenities found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 d-flex justify-content-center">{{ $amenities->links() }}</div>

                @can('amenities-delete')
                    @foreach($amenities as $amenity)
                        <div class="modal fade" id="deleteAmenityModal{{ $amenity->id }}" tabindex="-1"
                             role="dialog" aria-labelledby="deleteAmenityModalLabel{{ $amenity->id }}" aria-hidden="true">
                            <div class="modal-dialog" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="deleteAmenityModalLabel{{ $amenity->id }}">Delete Amenity</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                    </div>
                                    <div class="modal-body">Delete <strong>{{ $amenity->name }}</strong>? Assigned amenities cannot be deleted; set them inactive instead.</div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                                        <form action="{{ route('amenities.destroy', $amenity) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger">Delete Amenity</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endcan
            </div>
        </div>
    </div>
<script>
    document.getElementById('category').addEventListener('change', function () {
        document.getElementById('amenitySearchForm').submit();
    });

    document.getElementById('search').addEventListener('keypress', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            document.getElementById('amenitySearchForm').submit();
        }
    });
</script>
@include('layouts.partials.footer')
