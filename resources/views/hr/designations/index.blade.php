@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="card mb-4"><div class="card-body">
        <h4 class="card-title">Designations</h4>
        <form method="POST" action="{{ route('designations.store') }}" class="row">
            @csrf
            <div class="form-group col-md-3"><label>Department</label><select class="form-control" name="department_id" required><option value="">Select</option>@foreach($departments as $department)<option value="{{ $department->id }}">{{ $department->name }}</option>@endforeach</select></div>
            <div class="form-group col-md-3"><label>Designation</label><input class="form-control" name="name" required></div>
            <div class="form-group col-md-4"><label>Description</label><input class="form-control" name="description"></div>
            <div class="form-group col-md-2 d-flex align-items-end"><button class="btn btn-primary">Add</button></div>
        </form>
    </div></div>
    <div class="card"><div class="card-body"><div class="table-responsive"><table class="table table-striped">
        <thead><tr><th>Name</th><th>Department</th><th>Employees</th><th>Status</th><th></th></tr></thead><tbody>
        @forelse($designations as $designation)
            <tr>
                <td><input form="designation-update-{{ $designation->id }}" class="form-control mb-1" name="name" value="{{ $designation->name }}" required><input form="designation-update-{{ $designation->id }}" class="form-control" name="description" value="{{ $designation->description }}" placeholder="Description"></td>
                <td><select form="designation-update-{{ $designation->id }}" class="form-control" name="department_id" required>@foreach($departments as $department)<option value="{{ $department->id }}" @selected($department->id === $designation->department_id)>{{ $department->name }}</option>@endforeach</select></td>
                <td>{{ $designation->employees_count }}</td>
                <td><select form="designation-update-{{ $designation->id }}" class="form-control" name="is_active"><option value="1" @selected($designation->is_active)>Active</option><option value="0" @selected(!$designation->is_active)>Inactive</option></select></td>
                <td><form id="designation-update-{{ $designation->id }}" method="POST" action="{{ route('designations.update', $designation) }}">@csrf @method('PUT')<button class="btn btn-sm btn-success">Save</button></form>
                    @if(!$designation->employees_count)
                        <form method="POST" action="{{ route('designations.destroy', $designation) }}" class="d-inline" onsubmit="return confirm('Delete this designation?')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">Delete</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center">No designations yet.</td></tr>
        @endforelse
        </tbody></table></div>{{ $designations->links() }}</div></div>
</div>
@include('layouts.partials.footer')
