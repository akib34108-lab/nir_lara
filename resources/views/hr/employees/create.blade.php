@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="card-title mb-0">Create Employee</h4>
                <a class="btn btn-light" href="{{ route('employees.index') }}">Back</a>
            </div>
            <form method="POST" action="{{ route('employees.store') }}" class="row">
                @csrf
                <div class="form-group col-md-3"><label>First name</label><input class="form-control" name="first_name" value="{{ old('first_name') }}" required></div>
                <div class="form-group col-md-3"><label>Last name</label><input class="form-control" name="last_name" value="{{ old('last_name') }}" required></div>
                <div class="form-group col-md-3"><label>Email</label><input class="form-control" type="email" name="email" value="{{ old('email') }}"></div>
                <div class="form-group col-md-3"><label>Phone</label><input class="form-control" name="phone" value="{{ old('phone') }}" required></div>
                <div class="form-group col-md-3"><label>NID</label><input class="form-control" name="nid_number" value="{{ old('nid_number') }}"></div>
                <div class="form-group col-md-3"><label>Date of birth</label><input class="form-control" type="date" name="date_of_birth" value="{{ old('date_of_birth') }}"></div>
                <div class="form-group col-md-3"><label>Joining date</label><input class="form-control" type="date" name="joining_date" value="{{ old('joining_date') }}" required></div>
                <div class="form-group col-md-3">
                    <label>Gender</label>
                    <select class="form-control" name="gender">
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                    </select>
                </div>
                <div class="form-group col-md-3"><label>Department</label><select class="form-control" name="department_id" required><option value="">Select</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>{{ $department->name }}</option>@endforeach</select></div>
                <div class="form-group col-md-3"><label>Designation</label><select class="form-control" name="designation_id" required><option value="">Select</option>@foreach($designations as $designation)<option value="{{ $designation->id }}" @selected(old('designation_id') == $designation->id)>{{ $designation->name }} ({{ $designation->department->name }})</option>@endforeach</select></div>
                <div class="form-group col-md-3"><label>Monthly salary</label><input class="form-control" type="number" step="0.01" min="0" name="monthly_salary" value="{{ old('monthly_salary', 0) }}" required></div>
                <div class="form-group col-md-3"><label>OT hourly rate (optional)</label><input class="form-control" type="number" step="0.01" min="0" name="overtime_hourly_rate" value="{{ old('overtime_hourly_rate') }}"></div>
                <div class="form-group col-md-3"><label>Employment type</label><input class="form-control" name="employment_type" value="{{ old('employment_type', 'regular') }}" required></div>
                <div class="form-group col-md-3"><label>Bank account</label><input class="form-control" name="bank_account" value="{{ old('bank_account') }}"></div>
                <div class="form-group col-md-3"><label>Emergency contact</label><input class="form-control" name="emergency_contact" value="{{ old('emergency_contact') }}"></div>
                <div class="form-group col-md-6"><label>Address</label><input class="form-control" name="address" value="{{ old('address') }}"></div>
                <div class="form-group col-md-3"><label>Status</label><select class="form-control" name="status">@foreach(['active','inactive','terminated'] as $status)<option value="{{ $status }}" @selected(old('status', 'active') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
                <div class="col-12 mb-3">
                    <div class="form-check">
                        <label class="form-check-label">
                            <input class="form-check-input" type="checkbox" name="create_login_account" value="1" id="create-login-account" @checked(old('create_login_account'))>
                            Create Login Account
                        </label>
                    </div>
                </div>
                <div class="col-12 row {{ old('create_login_account') ? '' : 'd-none' }}" id="login-account-fields">
                    <div class="form-group col-md-4">
                        <label for="account-email">Account email</label>
                        <input class="form-control" type="email" name="account_email" id="account-email" value="{{ old('account_email', old('email')) }}">
                    </div>
                    <div class="form-group col-md-4">
                        <label for="account-password">Password</label>
                        <input class="form-control" type="password" name="account_password" id="account-password" autocomplete="new-password">
                    </div>
                    <div class="form-group col-md-4">
                        <label for="account-password-confirmation">Confirm password</label>
                        <input class="form-control" type="password" name="account_password_confirmation" id="account-password-confirmation" autocomplete="new-password">
                    </div>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary" type="submit">Create Employee</button>
                    <a class="btn btn-light" href="{{ route('employees.index') }}">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    @push('scripts')
        <script>
            document.getElementById('create-login-account').addEventListener('change', function () {
                document.getElementById('login-account-fields').classList.toggle('d-none', !this.checked);
            });
        </script>
    @endpush
@include('layouts.partials.footer')
