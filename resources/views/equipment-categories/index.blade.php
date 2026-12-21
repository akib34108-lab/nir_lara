@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('equipment.partials.alerts')
    <div class="card"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="card-title mb-0">Equipment Categories</h4>
            @can('equipment-category-create')<a class="btn btn-primary" href="{{ route('equipment-categories.create') }}"><i class="ti-plus"></i> Add Category</a>@endcan
        </div>
        <form method="GET" class="form-inline mb-3">
            <input class="form-control mr-2" name="search" value="{{ request('search') }}" placeholder="Name or code">
            <select class="form-control mr-2" name="status">
                <option value="">All statuses</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
            <button class="btn btn-outline-primary">Filter</button>
        </form>
        <div class="table-responsive"><table class="table table-hover">
            <thead><tr><th>Code</th><th>Name</th><th>Equipment</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($categories as $category)
                    <tr>
                        <td>{{ $category->category_code ?: '—' }}</td>
                        <td>{{ $category->name }}</td>
                        <td>{{ $category->equipment_count }}</td>
                        <td><span class="badge badge-{{ $category->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($category->status) }}</span></td>
                        <td class="text-nowrap">
                            @can('equipment-category-list')<a class="btn btn-sm btn-outline-info" href="{{ route('equipment-categories.show', $category) }}">View</a>@endcan
                            @can('equipment-category-edit')<a class="btn btn-sm btn-outline-primary" href="{{ route('equipment-categories.edit', $category) }}">Edit</a>@endcan
                            @can('equipment-category-delete')
                                <form class="d-inline" method="POST" action="{{ route('equipment-categories.destroy', $category) }}" onsubmit="return confirm('Delete this category?')">
                                    @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center">No equipment categories found.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        {{ $categories->links() }}
    </div></div>
</div>
@include('layouts.partials.footer')
