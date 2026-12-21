@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="card mb-4">
        <div class="card-body">
            <h4 class="card-title">Departments</h4>
            <form method="POST" action="{{ route('departments.store') }}" class="row">
                @csrf
                <div class="form-group col-md-4"><label>Name</label><input class="form-control" name="name" required></div>
                <div class="form-group col-md-6"><label>Description</label><input class="form-control" name="description"></div>
                <div class="form-group col-md-2 d-flex align-items-end"><button class="btn btn-primary">Add Department</button></div>
            </form>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead><tr><th>Department</th><th>Designations</th><th>Employees</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    @forelse($departments as $department)
                        <tr>
                            <td><input form="department-update-{{ $department->id }}" class="form-control mb-1" name="name" value="{{ $department->name }}" required><input form="department-update-{{ $department->id }}" class="form-control" name="description" value="{{ $department->description }}" placeholder="Description"></td>
                            <td>{{ $department->designations_count }}</td><td>{{ $department->employees_count }}</td>
                            <td><select form="department-update-{{ $department->id }}" class="form-control" name="is_active"><option value="1" @selected($department->is_active)>Active</option><option value="0" @selected(!$department->is_active)>Inactive</option></select></td>
                            <td><form id="department-update-{{ $department->id }}" method="POST" action="{{ route('departments.update', $department) }}">@csrf @method('PUT')<button class="btn btn-sm btn-success">Save</button></form>
                                @if(!$department->designations_count && !$department->employees_count)
                                    <form method="POST" action="{{ route('departments.destroy', $department) }}" class="d-inline" onsubmit="return confirm('Delete this department?')">
                                        @csrf @method('DELETE') <button class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center">No departments yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $departments->links() }}
        </div>
    </div>
</div>
@include('layouts.partials.footer')
