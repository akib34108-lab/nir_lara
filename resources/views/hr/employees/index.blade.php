@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="card"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="card-title mb-0">Employees</h4>
            @can('employees-create')
                <a class="btn btn-primary" href="{{ route('employees.create') }}"><i class="ti-plus"></i> Create Employee</a>
            @endcan
        </div>
        <form class="form-inline mb-3" method="GET"><input class="form-control mr-2" name="search" value="{{ request('search') }}" placeholder="Search code, name, phone"><select class="form-control mr-2" name="status"><option value="">All statuses</option>@foreach(['active','inactive','terminated'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select><button class="btn btn-outline-primary">Filter</button></form>
        <div class="table-responsive"><table class="table table-striped"><thead><tr><th>Code</th><th>Name</th><th>Department / Designation</th><th>Phone</th><th>Login Account</th><th>Status</th><th>Actions</th></tr></thead><tbody>
            @forelse($employees as $employee)
                <tr><td>{{ $employee->employee_code }}</td><td>{{ $employee->first_name }} {{ $employee->last_name }}</td><td>{{ $employee->department->name }} / {{ $employee->designation->name }}</td><td>{{ $employee->phone }}</td><td>{{ $employee->user?->email ?? 'No account' }}</td><td>{{ ucfirst($employee->status) }}</td><td><a class="btn btn-sm btn-info" href="{{ route('employees.show', $employee) }}">View</a> <a class="btn btn-sm btn-primary" href="{{ route('employees.edit', $employee) }}">Edit</a></td></tr>
            @empty
                <tr><td colspan="7" class="text-center">No employees found.</td></tr>
            @endforelse
        </tbody></table></div>{{ $employees->links() }}
    </div></div>
@include('layouts.partials.footer')
