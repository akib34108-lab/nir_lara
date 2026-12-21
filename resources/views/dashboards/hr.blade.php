@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    <div class="row">
        <div class="col-12 grid-margin">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Human Resource Management</h4>
                    <p class="card-description">Manage people, attendance, leave, payroll, and workplace records.</p>
                </div>
            </div>
        </div>
        @can('employees-list')
            <div class="col-md-6 col-xl-3 grid-margin stretch-card">
                <a class="card text-decoration-none" href="{{ route('employees.index') }}">
                    <div class="card-body">
                        <h5 class="card-title">Employees</h5>
                        <p class="card-description mb-0">Manage employee profiles and organizational records.</p>
                    </div>
                </a>
            </div>
        @endcan
        @can('attendance-list')
            <div class="col-md-6 col-xl-3 grid-margin stretch-card">
                <a class="card text-decoration-none" href="{{ route('attendance.index') }}">
                    <div class="card-body">
                        <h5 class="card-title">Attendance</h5>
                        <p class="card-description mb-0">Record and review work sessions and overtime.</p>
                    </div>
                </a>
            </div>
        @endcan
        @can('leave-list')
            <div class="col-md-6 col-xl-3 grid-margin stretch-card">
                <a class="card text-decoration-none" href="{{ route('leave-requests.index') }}">
                    <div class="card-body">
                        <h5 class="card-title">Leave Management</h5>
                        <p class="card-description mb-0">Review leave requests, balances, and decisions.</p>
                    </div>
                </a>
            </div>
        @endcan
        @can('payroll-list')
            <div class="col-md-6 col-xl-3 grid-margin stretch-card">
                <a class="card text-decoration-none" href="{{ route('payrolls.index') }}">
                    <div class="card-body">
                        <h5 class="card-title">Payroll</h5>
                        <p class="card-description mb-0">Prepare monthly payroll and track authorized payments.</p>
                    </div>
                </a>
            </div>
        @endcan
    </div>
</div>
@include('layouts.partials.footer')
