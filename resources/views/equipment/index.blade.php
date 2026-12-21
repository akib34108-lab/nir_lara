@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('equipment.partials.alerts')
    <div class="card"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="card-title mb-0">Equipment List</h4>
            @can('equipment-create')<a class="btn btn-primary" href="{{ route('equipment.create') }}"><i class="ti-plus"></i> Add Equipment</a>@endcan
        </div>
        <form method="GET" class="form-inline mb-3">
            <input class="form-control mr-2" name="search" value="{{ request('search') }}" placeholder="Name, code or serial number">
            <select class="form-control mr-2" name="category"><option value="">All categories</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>@endforeach</select>
            <select class="form-control mr-2" name="operational_status"><option value="">All conditions</option>@foreach(['available' => 'Available', 'out_of_service' => 'Out of Service', 'retired' => 'Retired'] as $value => $label)<option value="{{ $value }}" @selected(request('operational_status') === $value)>{{ $label }}</option>@endforeach</select>
            <button class="btn btn-outline-primary">Filter</button>
        </form>
        <div class="table-responsive"><table class="table table-hover">
            <thead><tr><th>Code / Name</th><th>Category</th><th>Brand / Model</th><th>Availability</th><th>Project / Site</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($equipment as $item)
                    <tr>
                        <td><strong>{{ $item->equipment_code }}</strong><br>{{ $item->name }}</td>
                        <td>{{ $item->category?->name ?? '—' }}</td>
                        <td>{{ trim(($item->brand ?: '').' '.($item->model ?: '')) ?: '—' }}</td>
                        <td>{{ $item->availability }}</td>
                        <td>{{ $item->activeAssignment?->project?->project_name ?? $item->activeAssignment?->site?->project_name ?? '—' }}</td>
                        <td class="text-nowrap">
                            @can('equipment-list')<a class="btn btn-sm btn-outline-info" href="{{ route('equipment.show', $item) }}">View</a>@endcan
                            @can('equipment-edit')<a class="btn btn-sm btn-outline-primary" href="{{ route('equipment.edit', $item) }}">Edit</a>@endcan
                            @can('equipment-delete')
                                <form class="d-inline" method="POST" action="{{ route('equipment.destroy', $item) }}" onsubmit="return confirm('Archive this equipment?')">
                                    @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Archive</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center">No equipment found.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        {{ $equipment->links() }}
    </div></div>
</div>
@include('layouts.partials.footer')
