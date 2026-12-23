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
        <thead><tr><th>Name</th><th>Department</th><th>Employees</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($designations as $designation)
            <tr data-inline-edit-row>
                <td>
                    <div data-view-mode>
                        <div class="font-weight-bold">{{ $designation->name }}</div>
                        <small class="text-muted">{{ $designation->description ?: 'No description' }}</small>
                    </div>
                    <div data-edit-mode class="d-none">
                        <input form="designation-update-{{ $designation->id }}" class="form-control mb-2" name="name" value="{{ $designation->name }}" aria-label="Designation name" required>
                        <input form="designation-update-{{ $designation->id }}" class="form-control" name="description" value="{{ $designation->description }}" aria-label="Designation description" placeholder="Description">
                    </div>
                </td>
                <td>
                    <span data-view-mode>{{ $designation->department->name }}</span>
                    <select data-edit-mode form="designation-update-{{ $designation->id }}" class="form-control d-none" name="department_id" aria-label="Department" required>
                        @if($designation->department && !$designation->department->is_active)
                            <option value="{{ $designation->department_id }}" selected>{{ $designation->department->name }} (Inactive)</option>
                        @endif
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}" @selected($department->id === $designation->department_id)>{{ $department->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td>{{ $designation->employees_count }}</td>
                <td>
                    <span data-view-mode class="badge {{ $designation->is_active ? 'badge-success' : 'badge-secondary' }}">{{ $designation->is_active ? 'Active' : 'Inactive' }}</span>
                    <select data-edit-mode form="designation-update-{{ $designation->id }}" class="form-control d-none" name="is_active" aria-label="Designation status">
                        <option value="1" @selected($designation->is_active)>Active</option>
                        <option value="0" @selected(!$designation->is_active)>Inactive</option>
                    </select>
                </td>
                <td class="text-nowrap">
                    <div class="d-flex flex-wrap">
                        <button type="button" class="btn btn-sm btn-primary mr-1 mb-1" data-view-mode data-row-edit>Edit</button>
                        <form id="designation-update-{{ $designation->id }}" data-row-update method="POST" action="{{ route('designations.update', $designation) }}" class="d-inline mr-1 mb-1">
                            @csrf @method('PUT')
                            <button type="submit" class="btn btn-sm btn-success d-none" data-edit-mode>Save</button>
                        </form>
                        <button type="button" class="btn btn-sm btn-light d-none mr-1 mb-1" data-edit-mode data-row-cancel>Cancel</button>
                        @if(!$designation->employees_count)
                            <form method="POST" action="{{ route('designations.destroy', $designation) }}" class="d-inline mb-1" data-view-mode onsubmit="return confirm('Delete this designation?')">
                                @csrf @method('DELETE') <button class="btn btn-sm btn-danger">Delete</button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center">No designations yet.</td></tr>
        @endforelse
        </tbody></table></div>{{ $designations->links() }}</div></div>
<script src="{{ asset('assets/js/inline-row-edit.js') }}"></script>
@include('layouts.partials.footer')
