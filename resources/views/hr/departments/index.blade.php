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
                        <tr data-inline-edit-row>
                            <td>
                                <div data-view-mode>
                                    <div class="font-weight-bold">{{ $department->name }}</div>
                                    <small class="text-muted">{{ $department->description ?: 'No description' }}</small>
                                </div>
                                <div data-edit-mode class="d-none">
                                    <input form="department-update-{{ $department->id }}" class="form-control mb-2" name="name" value="{{ $department->name }}" aria-label="Department name" required>
                                    <input form="department-update-{{ $department->id }}" class="form-control" name="description" value="{{ $department->description }}" aria-label="Department description" placeholder="Description">
                                </div>
                            </td>
                            <td>{{ $department->designations_count }}</td><td>{{ $department->employees_count }}</td>
                            <td>
                                <span data-view-mode class="badge {{ $department->is_active ? 'badge-success' : 'badge-secondary' }}">{{ $department->is_active ? 'Active' : 'Inactive' }}</span>
                                <select data-edit-mode form="department-update-{{ $department->id }}" class="form-control d-none" name="is_active" aria-label="Department status">
                                    <option value="1" @selected($department->is_active)>Active</option>
                                    <option value="0" @selected(!$department->is_active)>Inactive</option>
                                </select>
                            </td>
                            <td class="text-nowrap">
                                <div class="d-flex flex-wrap">
                                    <button type="button" class="btn btn-sm btn-primary mr-1 mb-1" data-view-mode data-row-edit>Edit</button>
                                    <form id="department-update-{{ $department->id }}" data-row-update method="POST" action="{{ route('departments.update', $department) }}" class="d-inline mr-1 mb-1">
                                        @csrf @method('PUT')
                                        <button type="submit" class="btn btn-sm btn-success d-none" data-edit-mode>Save</button>
                                    </form>
                                    <button type="button" class="btn btn-sm btn-light d-none mr-1 mb-1" data-edit-mode data-row-cancel>Cancel</button>
                                    @if(!$department->designations_count && !$department->employees_count)
                                        <form method="POST" action="{{ route('departments.destroy', $department) }}" class="d-inline mb-1" data-view-mode onsubmit="return confirm('Delete this department?')">
                                            @csrf @method('DELETE') <button class="btn btn-sm btn-danger">Delete</button>
                                        </form>
                                    @endif
                                </div>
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
<script src="{{ asset('assets/js/inline-row-edit.js') }}"></script>
@include('layouts.partials.footer')
