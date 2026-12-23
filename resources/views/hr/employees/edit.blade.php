@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="card"><div class="card-body">
        <h4 class="card-title">Edit {{ $employee->employee_code }}</h4>
        <form method="POST" action="{{ route('employees.update', $employee) }}" class="row">
            @csrf @method('PUT')
            <div class="form-group col-md-3"><label>First name</label><input class="form-control" name="first_name" value="{{ $employee->first_name }}" required></div>
            <div class="form-group col-md-3"><label>Last name</label><input class="form-control" name="last_name" value="{{ $employee->last_name }}" required></div>
            <div class="form-group col-md-3"><label>Email</label><input class="form-control" type="email" name="email" value="{{ $employee->email }}"></div>
            <div class="form-group col-md-3"><label>Phone</label><input class="form-control" name="phone" value="{{ $employee->phone }}" required></div>
            <div class="form-group col-md-3"><label>NID</label><input class="form-control" name="nid_number" value="{{ $employee->nid_number }}"></div>
            <div class="form-group col-md-3"><label>Date of birth</label><input class="form-control" type="date" name="date_of_birth" value="{{ optional($employee->date_of_birth)->format('Y-m-d') }}"></div>
            <div class="form-group col-md-3"><label>Joining date</label><input class="form-control" type="date" name="joining_date" value="{{ $employee->joining_date->format('Y-m-d') }}" required></div>
            <div class="form-group col-md-3">
                <label>Gender</label>
                <select class="form-control" name="gender">
                    <option value="Male" @selected($employee->gender === 'Male')>Male</option>
                    <option value="Female" @selected($employee->gender === 'Female')>Female</option>
                </select>
            </div>
            <div class="form-group col-md-3"><label>Department</label><select class="form-control" name="department_id" required>@foreach($departments as $department)<option value="{{ $department->id }}" @selected($department->id === $employee->department_id)>{{ $department->name }}</option>@endforeach</select></div>
            <div class="form-group col-md-3"><label>Designation</label><select class="form-control" name="designation_id" required>@foreach($designations as $designation)<option value="{{ $designation->id }}" @selected($designation->id === $employee->designation_id)>{{ $designation->name }} ({{ $designation->department->name }})</option>@endforeach</select></div>
            <div class="form-group col-md-3"><label>Monthly salary</label><input class="form-control" type="number" step="0.01" min="0" name="monthly_salary" value="{{ $employee->monthly_salary }}" required></div>
            <div class="form-group col-md-3"><label>OT hourly rate</label><input class="form-control" type="number" step="0.01" min="0" name="overtime_hourly_rate" value="{{ $employee->overtime_hourly_rate }}"></div>
            <div class="form-group col-md-3"><label>Employment type</label><input class="form-control" name="employment_type" value="{{ $employee->employment_type }}" required></div>
            <div class="form-group col-md-3"><label>Bank account</label><input class="form-control" name="bank_account" value="{{ $employee->bank_account }}"></div>
            <div class="form-group col-md-3"><label>Emergency contact</label><input class="form-control" name="emergency_contact" value="{{ $employee->emergency_contact }}"></div>
            <div class="form-group col-md-6"><label>Address</label><input class="form-control" name="address" value="{{ $employee->address }}"></div>
            <div class="form-group col-md-3"><label>Status</label><select class="form-control" name="status">@foreach(['active','inactive','terminated'] as $status)<option value="{{ $status }}" @selected($employee->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
            <div class="col-12"><button class="btn btn-primary">Save Changes</button> <a class="btn btn-light" href="{{ route('employees.show', $employee) }}">Cancel</a></div>
        </form>
    </div></div>
@include('layouts.partials.footer')
