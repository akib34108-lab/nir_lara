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
                    <h4 class="card-title mb-0">Floor Plans</h4>

                    <div class="d-flex align-items-center flex-wrap">

                        <form action="{{ route('floor-plans.index') }}"
                            method="GET"
                            id="floorPlanSearchForm"
                            class="d-flex align-items-center mb-0">

                            {{-- Search --}}
                            <div class="mr-2">
                                <input type="text"
                                    name="search"
                                    id="search"
                                    value="{{ request('search') }}"
                                    class="form-control"
                                    placeholder="Search floor plan..."
                                    style="width: 220px;">
                            </div>

                            {{-- Floor Filter --}}
                            <div class="mr-2">
                                <select name="floor_id"
                                        id="floor_id"
                                        class="form-control"
                                        style="width: 250px;">
                                    <option value="">All Floors</option>

                                    @foreach($floors as $floor)
                                        <option value="{{ $floor->id }}"
                                            {{ (string) request('floor_id') === (string) $floor->id ? 'selected' : '' }}>
                                            {{ $floor->building?->name }} - {{ $floor->name }} ({{ $floor->floor_number }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                        </form>

                        {{-- Upload Floor Plan --}}
                        @can('floor-plans-create')
                            <a href="{{ route('floor-plans.create') }}" class="btn btn-primary">
                                <i class="ti-plus"></i> Upload Floor Plan
                            </a>
                        @endcan

                    </div>
                </div>

                @include('floor-plans._table', ['floorPlans' => $floorPlans])
                <div class="mt-3 d-flex justify-content-center">{{ $floorPlans->links() }}</div>
            </div>
        </div>
    </div>
<script>
    document.getElementById('floor_id').addEventListener('change', function () {
        document.getElementById('floorPlanSearchForm').submit();
    });

    document.getElementById('search').addEventListener('keypress', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            document.getElementById('floorPlanSearchForm').submit();
        }
    });
</script>
@include('layouts.partials.footer')
