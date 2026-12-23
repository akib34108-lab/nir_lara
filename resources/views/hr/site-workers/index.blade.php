@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="card mb-4"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center">
            <h4 class="card-title mb-0">Site Workers and Contractors</h4>
            @can('site-workers-create')
                <a class="btn btn-primary" href="{{ route('site-workers.create') }}"><i class="ti-plus"></i> Add Site Worker</a>
            @endcan
        </div>
    </div></div>
    <div class="card"><div class="card-body">
        <form class="form-inline mb-3"><input class="form-control mr-2" name="search" value="{{ request('search') }}" placeholder="Search workers"><button class="btn btn-outline-primary">Search</button></form>
        <div class="table-responsive"><table class="table table-striped"><thead><tr><th>Code</th><th>Name</th><th>Contractor</th><th>Phone</th><th>NID</th><th>Joining date</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($workers as $worker)
            <tr>
                <td>{{ $worker->worker_code }}</td>
                <td>{{ $worker->name }}</td>
                <td>{{ $worker->contractor_name ?: '—' }}</td>
                <td>{{ $worker->phone }}</td>
                <td>{{ $worker->nid_number ?: '—' }}</td>
                <td>{{ $worker->joining_date?->format('Y-m-d') ?? '—' }}</td>
                <td>{{ ucfirst($worker->status) }}</td>
                <td class="text-nowrap">
                    <div class="dropdown">
                        <button class="btn btn-light btn-sm" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Actions for site worker {{ $worker->worker_code }}">
                            <i class="ti-more-alt"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                            <a class="dropdown-item" href="{{ route('site-workers.show', $worker) }}"><i class="ti-eye mr-2"></i>View</a>
                            @can('site-workers-edit')
                                <a class="dropdown-item" href="{{ route('site-workers.edit', $worker) }}"><i class="ti-pencil mr-2"></i>Edit</a>
                            @endcan
                            @can('site-workers-delete')
                                <form method="POST" action="{{ route('site-workers.destroy', $worker) }}" onsubmit="return confirm('Delete this site worker?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="dropdown-item text-danger" type="submit"><i class="ti-trash mr-2"></i>Delete</button>
                                </form>
                            @endcan
                        </div>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center">No site workers found.</td></tr>
        @endforelse
        </tbody></table></div>{{ $workers->links() }}
    </div></div>
@include('layouts.partials.footer')
