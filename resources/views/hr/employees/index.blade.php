@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="card mb-4"><div class="card-body">
        <h4 class="card-title">Employees</h4>
        <form method="POST" action="{{ route('employees.store') }}" class="row">
            @csrf
            <div class="form-group col-md-3"><label>First name</label><input class="form-control" name="first_name" required></div>
            <div class="form-group col-md-3"><label>Last name</label><input class="form-control" name="last_name" required></div>
            <div class="form-group col-md-3"><label>Email</label><input class="form-control" type="email" name="email"></div>
            <div class="form-group col-md-3"><label>Phone</label><input class="form-control" name="phone" required></div>
            <div class="form-group col-md-3"><label>NID</label><input class="form-control" name="nid_number"></div>
            <div class="form-group col-md-3"><label>Date of birth</label><input class="form-control" type="date" name="date_of_birth"></div>
            <div class="form-group col-md-3"><label>Joining date</label><input class="form-control" type="date" name="joining_date" required></div>
            <div class="form-group col-md-3"><label>Gender</label><input class="form-control" name="gender"></div>
            <div class="form-group col-md-3"><label>Department</label><select class="form-control" name="department_id" required><option value="">Select</option>@foreach($departments as $department)<option value="{{ $department->id }}">{{ $department->name }}</option>@endforeach</select></div>
            <div class="form-group col-md-3"><label>Designation</label><select class="form-control" name="designation_id" required><option value="">Select</option>@foreach($designations as $designation)<option value="{{ $designation->id }}">{{ $designation->name }} ({{ $designation->department->name }})</option>@endforeach</select></div>
            <div class="form-group col-md-3"><label>Monthly salary</label><input class="form-control" type="number" step="0.01" min="0" name="monthly_salary" value="0" required></div>
            <div class="form-group col-md-3"><label>OT hourly rate (optional)</label><input class="form-control" type="number" step="0.01" min="0" name="overtime_hourly_rate"></div>
            <div class="form-group col-md-3"><label>Employment type</label><input class="form-control" name="employment_type" value="regular" required></div>
            <div class="form-group col-md-3"><label>Bank account</label><input class="form-control" name="bank_account"></div>
            <div class="form-group col-md-3"><label>Emergency contact</label><input class="form-control" name="emergency_contact"></div>
            <div class="form-group col-md-6"><label>Address</label><input class="form-control" name="address"></div>
            <div class="form-group col-md-3"><label>Status</label><select class="form-control" name="status"><option value="active">Active</option><option value="inactive">Inactive</option><option value="terminated">Terminated</option></select></div>
            <div class="form-group col-md-3 d-flex align-items-end"><button class="btn btn-primary">Create Employee</button></div>
        </form>
    </div></div>
    <div class="card"><div class="card-body">
        <form class="form-inline mb-3" method="GET"><input class="form-control mr-2" name="search" value="{{ request('search') }}" placeholder="Search code, name, phone"><select class="form-control mr-2" name="status"><option value="">All statuses</option>@foreach(['active','inactive','terminated'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select><button class="btn btn-outline-primary">Filter</button></form>
        <div class="table-responsive"><table class="table table-striped"><thead><tr><th>Code</th><th>Name</th><th>Department / Designation</th><th>Phone</th><th>Status</th><th>Actions</th></tr></thead><tbody>
            @forelse($employees as $employee)
                <tr><td>{{ $employee->employee_code }}</td><td>{{ $employee->first_name }} {{ $employee->last_name }}</td><td>{{ $employee->department->name }} / {{ $employee->designation->name }}</td><td>{{ $employee->phone }}</td><td>{{ ucfirst($employee->status) }}</td><td><a class="btn btn-sm btn-info" href="{{ route('employees.show', $employee) }}">View</a> <a class="btn btn-sm btn-primary" href="{{ route('employees.edit', $employee) }}">Edit</a></td></tr>
            @empty
                <tr><td colspan="6" class="text-center">No employees found.</td></tr>
            @endforelse
        </tbody></table></div>{{ $employees->links() }}
    </div></div>
</div>
@include('layouts.partials.footer')
