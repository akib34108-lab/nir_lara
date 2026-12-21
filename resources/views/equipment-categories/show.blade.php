@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('equipment.partials.alerts')
    <div class="card mb-4"><div class="card-body">
        <div class="d-flex justify-content-between">
            <div><h4 class="card-title">{{ $equipmentCategory->name }}</h4><p>{{ $equipmentCategory->description ?: 'No description' }}</p></div>
            @can('equipment-category-edit')<a class="btn btn-outline-primary align-self-start" href="{{ route('equipment-categories.edit', $equipmentCategory) }}">Edit</a>@endcan
        </div>
        <p><strong>Code:</strong> {{ $equipmentCategory->category_code ?: '—' }} &nbsp; <strong>Status:</strong> {{ ucfirst($equipmentCategory->status) }}</p>
        <a href="{{ route('equipment-categories.index') }}" class="btn btn-light">Back to Categories</a>
    </div></div>
    <div class="card"><div class="card-body">
        <h5>Equipment in this category</h5>
        <div class="table-responsive"><table class="table"><thead><tr><th>Code</th><th>Name</th><th>Brand / Model</th><th></th></tr></thead><tbody>
            @forelse($equipment as $item)
                <tr><td>{{ $item->equipment_code }}</td><td>{{ $item->name }}</td><td>{{ trim(($item->brand ?: '').' '.($item->model ?: '')) ?: '—' }}</td><td><a href="{{ route('equipment.show', $item) }}">View</a></td></tr>
            @empty
                <tr><td colspan="4" class="text-center">No equipment in this category.</td></tr>
            @endforelse
        </tbody></table></div>
        {{ $equipment->links() }}
    </div></div>
</div>
@include('layouts.partials.footer')
