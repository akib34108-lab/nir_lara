@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="card mb-4"><div class="card-body">
        <h4 class="card-title">Site Workers and Contractors</h4>
        <form method="POST" action="{{ route('site-workers.store') }}" class="row">
            @csrf
            <div class="form-group col-md-3"><label>Name</label><input class="form-control" name="name" required></div>
            <div class="form-group col-md-3"><label>Contractor</label><input class="form-control" name="contractor_name"></div>
            <div class="form-group col-md-2"><label>Phone</label><input class="form-control" name="phone" required></div>
            <div class="form-group col-md-2"><label>NID</label><input class="form-control" name="nid_number"></div>
            <div class="form-group col-md-2"><label>Joining date</label><input class="form-control" type="date" name="joining_date"></div>
            <div class="form-group col-md-2"><label>Status</label><select class="form-control" name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
            <div class="form-group col-md-2 d-flex align-items-end"><button class="btn btn-primary">Add Worker</button></div>
        </form>
    </div></div>
    <div class="card"><div class="card-body">
        <form class="form-inline mb-3"><input class="form-control mr-2" name="search" value="{{ request('search') }}" placeholder="Search workers"><button class="btn btn-outline-primary">Search</button></form>
        <div class="table-responsive"><table class="table table-striped"><thead><tr><th>Code</th><th>Name / Contractor</th><th>Phone</th><th>NID</th><th>Status</th><th>Update</th></tr></thead><tbody>
        @forelse($workers as $worker)
            <tr>
                <td>{{ $worker->worker_code }}</td>
                <td><input form="worker-update-{{ $worker->id }}" class="form-control mb-1" name="name" value="{{ $worker->name }}" required><input form="worker-update-{{ $worker->id }}" class="form-control" name="contractor_name" value="{{ $worker->contractor_name }}" placeholder="Contractor"></td>
                <td><input form="worker-update-{{ $worker->id }}" class="form-control" name="phone" value="{{ $worker->phone }}" required></td>
                <td><input form="worker-update-{{ $worker->id }}" class="form-control" name="nid_number" value="{{ $worker->nid_number }}"></td>
                <td><input form="worker-update-{{ $worker->id }}" class="form-control mb-1" type="date" name="joining_date" value="{{ optional($worker->joining_date)->format('Y-m-d') }}"><select form="worker-update-{{ $worker->id }}" class="form-control" name="status"><option value="active" @selected($worker->status === 'active')>Active</option><option value="inactive" @selected($worker->status === 'inactive')>Inactive</option></select></td>
                <td><form id="worker-update-{{ $worker->id }}" method="POST" action="{{ route('site-workers.update', $worker) }}">@csrf @method('PUT')<button class="btn btn-sm btn-success">Save</button></form></td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center">No site workers found.</td></tr>
        @endforelse
        </tbody></table></div>{{ $workers->links() }}
    </div></div>
</div>
@include('layouts.partials.footer')
