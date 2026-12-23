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
        @if($recruitmentSummary)
            <div class="col-12 grid-margin">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <div>
                                <h5 class="card-title">Recruitment Overview</h5>
                                <p class="mb-0 text-muted">
                                    {{ $recruitmentSummary['published_vacancies'] }} published vacancies ·
                                    {{ $recruitmentSummary['application_total'] }} total applications ·
                                    {{ $recruitmentSummary['interview_total'] }} scheduled interviews ·
                                    {{ $recruitmentSummary['application_statuses']->get('hired', 0) }} hired
                                </p>
                            </div>
                            <a class="btn btn-outline-primary mt-2 mt-md-0" href="{{ route('job-applications.index') }}">Open Recruitment</a>
                        </div>
                        <div class="row mt-3">
                            @foreach(['applied' => 'Applied', 'screening' => 'Screening', 'interview' => 'Interview stage', 'offered' => 'Offered', 'hired' => 'Hired', 'rejected' => 'Rejected'] as $status => $label)
                                <div class="col-6 col-md-2 mb-2"><span class="text-muted small">{{ $label }}</span><br><strong>{{ $recruitmentSummary['application_statuses']->get($status, 0) }}</strong></div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
@include('layouts.partials.footer')
