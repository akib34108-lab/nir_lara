@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')

<style>
    .main-panel .content-wrapper {
        background: #f5f7fb;
        padding: 25px;
    }

    .dashboard-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 25px;
    }

    .dashboard-heading h3 {
        color: #172b4d;
        font-weight: 700;
        margin-bottom: 6px;
    }

    .dashboard-heading p {
        color: #8492a6;
        margin: 0;
        font-size: 13px;
    }

    .dashboard-card {
        background: #fff;
        border: 1px solid #edf0f5;
        border-radius: 12px;
        padding: 22px;
        height: 100%;
        box-shadow: 0 3px 15px rgba(20,40,80,.04);
    }

    .stat-card {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .stat-card h3 {
        font-size: 25px;
        font-weight: 700;
        color: #172b4d;
        margin: 10px 0 5px;
    }

    .stat-card p {
        color: #8492a6;
        font-size: 13px;
        margin: 0;
    }

    .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        justify-content: center;
        align-items: center;
        font-size: 23px;
    }

    .icon-blue { background: #e9f1ff; color: #3973d6; }
    .icon-green { background: #e6f7ef; color: #20a36b; }
    .icon-orange { background: #fff2e5; color: #ed9135; }
    .icon-purple { background: #f1ebff; color: #8257d8; }
    .icon-red { background: #ffeaea; color: #dc5555; }
    .icon-cyan { background: #e5f8fc; color: #20a4bb; }

    .stat-change {
        font-size: 11px;
        font-weight: 600;
        margin-top: 8px;
        display: inline-block;
    }

    .positive { color: #20a36b; }
    .negative { color: #dc5555; }

    .section-title {
        color: #172b4d;
        font-size: 17px;
        font-weight: 700;
        margin-bottom: 5px;
    }

    .section-subtitle {
        color: #8492a6;
        font-size: 12px;
        margin-bottom: 20px;
    }

    .project-card {
        border: 1px solid #edf0f5;
        border-radius: 10px;
        padding: 16px;
        height: 100%;
    }

    .project-card h6 {
        font-weight: 700;
        color: #344563;
    }

    .project-location {
        color: #8492a6;
        font-size: 12px;
    }

    .project-status {
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 600;
        white-space: nowrap;
    }

    .status-active { background: #e6f7ef; color: #168653; }
    .status-pending { background: #fff3df; color: #d58a22; }
    .status-completed { background: #e9f1ff; color: #3973d6; }
    .status-hold { background: #ffe9e9; color: #d94c4c; }

    .progress {
        height: 8px;
        border-radius: 10px;
        background: #edf0f5;
    }

    .progress-bar {
        border-radius: 10px;
    }

    .table thead th {
        color: #8492a6;
        font-size: 11px;
        font-weight: 600;
        border-top: 0;
        border-bottom: 1px solid #edf0f5;
        white-space: nowrap;
    }

    .table tbody td {
        color: #526179;
        font-size: 12px;
        vertical-align: middle;
    }

    .table tbody tr:last-child td {
        border-bottom: 0;
    }

    .amount {
        font-weight: 700;
        color: #172b4d !important;
        white-space: nowrap;
    }

    .activity-item {
        display: flex;
        gap: 12px;
        padding-bottom: 20px;
        position: relative;
    }

    .activity-item:not(:last-child):before {
        content: '';
        position: absolute;
        left: 16px;
        top: 35px;
        height: calc(100% - 20px);
        border-left: 1px dashed #dce2eb;
    }

    .activity-icon {
        width: 34px;
        height: 34px;
        min-width: 34px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #e9f1ff;
        color: #3973d6;
    }

    .activity-item h6 {
        color: #344563;
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 4px;
    }

    .activity-item p {
        color: #8492a6;
        font-size: 11px;
        margin-bottom: 4px;
    }

    .activity-item small {
        color: #a0aaba;
        font-size: 10px;
    }

    .milestone-date {
        background: #f1f5ff;
        color: #3973d6;
        border-radius: 9px;
        padding: 9px;
        min-width: 52px;
        text-align: center;
    }

    .milestone-date strong {
        display: block;
        font-size: 19px;
    }

    .milestone-date span {
        font-size: 10px;
        text-transform: uppercase;
    }

    .attendance-number {
        font-size: 22px;
        font-weight: 700;
        color: #172b4d;
    }

    .budget-summary {
        display: flex;
        justify-content: space-between;
        margin-bottom: 8px;
        font-size: 12px;
    }

    @media(max-width: 767px) {
        .main-panel .content-wrapper {
            padding: 15px;
        }
    }
</style>

<div class="main-panel">
<div class="content-wrapper">

    <!-- Heading -->
    <div class="dashboard-heading">
        <div>
            <h3>Welcome {{ Auth::check() ? Auth::user()->name : 'to Nirmanic' }}</h3>
            <p>Here's what's happening across your construction business today.</p>
        </div>

        <div class="d-flex align-items-center">
            <span class="text-muted small">
                <i class="mdi mdi-calendar mr-1"></i>
                23 December 2026
            </span>
        </div>
    </div>

    <!-- Primary Statistics -->
    <div class="row mb-3">

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="dashboard-card stat-card">
                <div>
                    <p>Total Projects</p>
                    <h3>24</h3>
                    <span class="stat-change positive">
                        <i class="mdi mdi-trending-up"></i> 12% this year
                    </span>
                </div>
                <div class="stat-icon icon-blue">
                    <i class="mdi mdi-domain"></i>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="dashboard-card stat-card">
                <div>
                    <p>Active Projects</p>
                    <h3>12</h3>
                    <span class="stat-change positive">
                        <i class="mdi mdi-check-circle"></i> Currently running
                    </span>
                </div>
                <div class="stat-icon icon-green">
                    <i class="mdi mdi-office-building"></i>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="dashboard-card stat-card">
                <div>
                    <p>Completed Projects</p>
                    <h3>9</h3>
                    <span class="stat-change positive">
                        <i class="mdi mdi-trending-up"></i> 3 completed recently
                    </span>
                </div>
                <div class="stat-icon icon-purple">
                    <i class="mdi mdi-check-decagram"></i>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="dashboard-card stat-card">
                <div>
                    <p>On Hold Projects</p>
                    <h3>3</h3>
                    <span class="stat-change negative">
                        <i class="mdi mdi-alert-circle-outline"></i> Needs attention
                    </span>
                </div>
                <div class="stat-icon icon-orange">
                    <i class="mdi mdi-pause-circle-outline"></i>
                </div>
            </div>
        </div>

    </div>

    <!-- Business Statistics -->
    <div class="row mb-4">

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="dashboard-card stat-card">
                <div>
                    <p>Total Clients</p>
                    <h3>86</h3>
                    <span class="stat-change positive">+8 new clients</span>
                </div>
                <div class="stat-icon icon-cyan">
                    <i class="mdi mdi-account-group-outline"></i>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="dashboard-card stat-card">
                <div>
                    <p>Employees</p>
                    <h3>48</h3>
                    <span class="stat-change positive">Active workforce</span>
                </div>
                <div class="stat-icon icon-blue">
                    <i class="mdi mdi-account-tie"></i>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="dashboard-card stat-card">
                <div>
                    <p>Site Workers</p>
                    <h3>124</h3>
                    <span class="stat-change positive">Across 12 sites</span>
                </div>
                <div class="stat-icon icon-orange">
                    <i class="mdi mdi-hard-hat"></i>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="dashboard-card stat-card">
                <div>
                    <p>Total Suppliers</p>
                    <h3>32</h3>
                    <span class="stat-change positive">Registered suppliers</span>
                </div>
                <div class="stat-icon icon-purple">
                    <i class="mdi mdi-truck-delivery-outline"></i>
                </div>
            </div>
        </div>

    </div>

    <!-- Financial Overview -->
    <div class="row mb-4">

        <div class="col-lg-8 mb-3">
            <div class="dashboard-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="section-title">Financial Overview</h4>
                        <p class="section-subtitle">Income and expenses summary</p>
                    </div>
                    <span class="badge badge-light">Year 2026</span>
                </div>

                <div class="row mb-4">
                    <div class="col-md-4 mb-3">
                        <p class="text-muted small mb-1">Total Income</p>
                        <h4 class="font-weight-bold text-success">৳ 2.85 Cr</h4>
                    </div>
                    <div class="col-md-4 mb-3">
                        <p class="text-muted small mb-1">Total Expenses</p>
                        <h4 class="font-weight-bold text-danger">৳ 1.92 Cr</h4>
                    </div>
                    <div class="col-md-4 mb-3">
                        <p class="text-muted small mb-1">Net Balance</p>
                        <h4 class="font-weight-bold text-primary">৳ 93 Lac</h4>
                    </div>
                </div>

                <canvas id="financial-chart" height="110"></canvas>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="dashboard-card">
                <h4 class="section-title">Project Budget Overview</h4>
                <p class="section-subtitle">Overall budget utilization</p>

                <div class="text-center py-3">
                    <h2 class="font-weight-bold text-primary">৳ 5.5 Cr</h2>
                    <p class="text-muted small">Total Estimated Budget</p>
                </div>

                <div class="budget-summary">
                    <span class="text-muted">Actual Expenses</span>
                    <strong>৳ 3.2 Cr</strong>
                </div>
                <div class="progress mb-3">
                    <div class="progress-bar bg-primary" style="width:58%"></div>
                </div>

                <div class="budget-summary">
                    <span class="text-muted">Remaining Budget</span>
                    <strong class="text-success">৳ 2.3 Cr</strong>
                </div>
                <div class="progress">
                    <div class="progress-bar bg-success" style="width:42%"></div>
                </div>

                <div class="mt-4 pt-3 border-top">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted small">Budget Utilization</span>
                        <strong>58%</strong>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Project Progress -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="dashboard-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="section-title">Project Progress</h4>
                        <p class="section-subtitle mb-0">Construction progress of ongoing projects</p>
                    </div>
                    <a href="#" class="btn btn-outline-primary btn-sm">View Projects</a>
                </div>

                <div class="row">

                    <div class="col-lg-4 mb-3">
                        <div class="project-card">
                            <div class="d-flex justify-content-between mb-3">
                                <h6>Green Valley Tower</h6>
                                <span class="project-status status-active">Active</span>
                            </div>
                            <p class="project-location">
                                <i class="mdi mdi-map-marker-outline"></i>
                                Chattogram
                            </p>
                            <div class="d-flex justify-content-between small mb-2">
                                <span class="text-muted">Overall Progress</span>
                                <strong>75%</strong>
                            </div>
                            <div class="progress mb-3">
                                <div class="progress-bar bg-success" style="width:75%"></div>
                            </div>
                            <div class="d-flex justify-content-between small">
                                <span class="text-muted">Budget: ৳ 1.8 Cr</span>
                                <span class="text-muted">12 Floors</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4 mb-3">
                        <div class="project-card">
                            <div class="d-flex justify-content-between mb-3">
                                <h6>Sky Residency</h6>
                                <span class="project-status status-active">Active</span>
                            </div>
                            <p class="project-location">
                                <i class="mdi mdi-map-marker-outline"></i>
                                Dhaka
                            </p>
                            <div class="d-flex justify-content-between small mb-2">
                                <span class="text-muted">Overall Progress</span>
                                <strong>55%</strong>
                            </div>
                            <div class="progress mb-3">
                                <div class="progress-bar bg-info" style="width:55%"></div>
                            </div>
                            <div class="d-flex justify-content-between small">
                                <span class="text-muted">Budget: ৳ 2.1 Cr</span>
                                <span class="text-muted">10 Floors</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4 mb-3">
                        <div class="project-card">
                            <div class="d-flex justify-content-between mb-3">
                                <h6>Urban Heights</h6>
                                <span class="project-status status-pending">In Progress</span>
                            </div>
                            <p class="project-location">
                                <i class="mdi mdi-map-marker-outline"></i>
                                Chattogram
                            </p>
                            <div class="d-flex justify-content-between small mb-2">
                                <span class="text-muted">Overall Progress</span>
                                <strong>35%</strong>
                            </div>
                            <div class="progress mb-3">
                                <div class="progress-bar bg-warning" style="width:35%"></div>
                            </div>
                            <div class="d-flex justify-content-between small">
                                <span class="text-muted">Budget: ৳ 1.6 Cr</span>
                                <span class="text-muted">8 Floors</span>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- Recent Projects and Attendance -->
    <div class="row mb-4">

        <div class="col-lg-8 mb-3">
            <div class="dashboard-card">
                <h4 class="section-title">Recent Projects</h4>
                <p class="section-subtitle">Latest project activities</p>

                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Project Code</th>
                                <th>Project Name</th>
                                <th>Manager</th>
                                <th>Budget</th>
                                <th>Progress</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>PRJ-001</td>
                                <td class="font-weight-bold">Green Valley Tower</td>
                                <td>Mr. Hasan</td>
                                <td class="amount">৳ 1.8 Cr</td>
                                <td>75%</td>
                                <td><span class="project-status status-active">Active</span></td>
                            </tr>
                            <tr>
                                <td>PRJ-002</td>
                                <td class="font-weight-bold">Sky Residency</td>
                                <td>Mr. Karim</td>
                                <td class="amount">৳ 2.1 Cr</td>
                                <td>55%</td>
                                <td><span class="project-status status-active">Active</span></td>
                            </tr>
                            <tr>
                                <td>PRJ-003</td>
                                <td class="font-weight-bold">Urban Heights</td>
                                <td>Mr. Rahman</td>
                                <td class="amount">৳ 1.6 Cr</td>
                                <td>35%</td>
                                <td><span class="project-status status-pending">In Progress</span></td>
                            </tr>
                            <tr>
                                <td>PRJ-004</td>
                                <td class="font-weight-bold">Sunrise Apartments</td>
                                <td>Mr. Alam</td>
                                <td class="amount">৳ 95 Lac</td>
                                <td>100%</td>
                                <td><span class="project-status status-completed">Completed</span></td>
                            </tr>
                            <tr>
                                <td>PRJ-005</td>
                                <td class="font-weight-bold">Royal Garden</td>
                                <td>Mr. Hasan</td>
                                <td class="amount">৳ 1.2 Cr</td>
                                <td>20%</td>
                                <td><span class="project-status status-hold">On Hold</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="dashboard-card">
                <h4 class="section-title">Today's Attendance</h4>
                <p class="section-subtitle">Employee attendance overview</p>

                <div class="row text-center">
                    <div class="col-6 mb-4">
                        <div class="attendance-number text-success">42</div>
                        <small class="text-muted">Present</small>
                    </div>
                    <div class="col-6 mb-4">
                        <div class="attendance-number text-danger">4</div>
                        <small class="text-muted">Absent</small>
                    </div>
                    <div class="col-6">
                        <div class="attendance-number text-warning">2</div>
                        <small class="text-muted">Late</small>
                    </div>
                    <div class="col-6">
                        <div class="attendance-number text-primary">124</div>
                        <small class="text-muted">Site Workers</small>
                    </div>
                </div>

                <hr>

                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted small">Employee Attendance</span>
                    <strong>87.5%</strong>
                </div>

                <div class="progress">
                    <div class="progress-bar bg-success" style="width:87.5%"></div>
                </div>
            </div>
        </div>

    </div>

    <!-- Procurement and Milestones -->
    <div class="row mb-4">

        <div class="col-lg-7 mb-3">
            <div class="dashboard-card">
                <h4 class="section-title">Recent Purchase Requests</h4>
                <p class="section-subtitle">Latest procurement activities</p>

                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Request ID</th>
                                <th>Project</th>
                                <th>Material</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>PR-1025</td>
                                <td>Green Valley</td>
                                <td>Rod & Cement</td>
                                <td class="amount">৳ 4,50,000</td>
                                <td><span class="project-status status-pending">Pending</span></td>
                            </tr>
                            <tr>
                                <td>PR-1024</td>
                                <td>Sky Residency</td>
                                <td>Bricks</td>
                                <td class="amount">৳ 1,20,000</td>
                                <td><span class="project-status status-active">Approved</span></td>
                            </tr>
                            <tr>
                                <td>PR-1023</td>
                                <td>Urban Heights</td>
                                <td>Electrical Items</td>
                                <td class="amount">৳ 85,000</td>
                                <td><span class="project-status status-active">Completed</span></td>
                            </tr>
                            <tr>
                                <td>PR-1022</td>
                                <td>Green Valley</td>
                                <td>Sand</td>
                                <td class="amount">৳ 65,000</td>
                                <td><span class="project-status status-pending">Pending</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5 mb-3">
            <div class="dashboard-card">
                <h4 class="section-title">Upcoming Milestones</h4>
                <p class="section-subtitle">Important project deadlines</p>

                <div class="d-flex mb-4">
                    <div class="milestone-date mr-3">
                        <strong>28</strong>
                        <span>Dec</span>
                    </div>
                    <div>
                        <h6 class="font-weight-bold mb-1">Foundation Completion</h6>
                        <p class="text-muted small mb-1">Green Valley Tower</p>
                        <span class="project-status status-pending">Upcoming</span>
                    </div>
                </div>

                <div class="d-flex mb-4">
                    <div class="milestone-date mr-3">
                        <strong>05</strong>
                        <span>Jan</span>
                    </div>
                    <div>
                        <h6 class="font-weight-bold mb-1">Floor Slab Casting</h6>
                        <p class="text-muted small mb-1">Sky Residency</p>
                        <span class="project-status status-pending">Upcoming</span>
                    </div>
                </div>

                <div class="d-flex mb-4">
                    <div class="milestone-date mr-3">
                        <strong>12</strong>
                        <span>Jan</span>
                    </div>
                    <div>
                        <h6 class="font-weight-bold mb-1">Electrical Installation</h6>
                        <p class="text-muted small mb-1">Urban Heights</p>
                        <span class="project-status status-pending">Upcoming</span>
                    </div>
                </div>

            </div>
        </div>

    </div>

    <!-- Recent Activities -->
    <div class="row mb-3">
        <div class="col-12">
            <div class="dashboard-card">
                <h4 class="section-title">Recent System Activities</h4>
                <p class="section-subtitle">Latest updates from your management system</p>

                <div class="row">

                    <div class="col-lg-3 col-md-6">
                        <div class="activity-item">
                            <div class="activity-icon">
                                <i class="mdi mdi-cash-check"></i>
                            </div>
                            <div>
                                <h6>Client Payment Received</h6>
                                <p>৳ 5,00,000 received for Green Valley.</p>
                                <small>Today, 10:30 AM</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="activity-item">
                            <div class="activity-icon">
                                <i class="mdi mdi-package-variant"></i>
                            </div>
                            <div>
                                <h6>Purchase Request Created</h6>
                                <p>New material request submitted.</p>
                                <small>Today, 09:45 AM</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="activity-item">
                            <div class="activity-icon">
                                <i class="mdi mdi-account-plus-outline"></i>
                            </div>
                            <div>
                                <h6>New Employee Added</h6>
                                <p>New site engineer joined the team.</p>
                                <small>Yesterday, 04:15 PM</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="activity-item">
                            <div class="activity-icon">
                                <i class="mdi mdi-progress-check"></i>
                            </div>
                            <div>
                                <h6>Project Progress Updated</h6>
                                <p>Sky Residency reached 55% progress.</p>
                                <small>Yesterday, 02:20 PM</small>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var chartElement = document.getElementById('financial-chart');

    if (chartElement && typeof Chart !== 'undefined') {
        new Chart(chartElement, {
            type: 'bar',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
                         'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                datasets: [
                    {
                        label: 'Income',
                        data: [18, 22, 20, 25, 28, 24, 30, 27, 32, 29, 35, 38],
                        backgroundColor: '#20a36b',
                        borderRadius: 5
                    },
                    {
                        label: 'Expenses',
                        data: [12, 15, 14, 18, 20, 17, 22, 19, 23, 21, 25, 26],
                        backgroundColor: '#3973d6',
                        borderRadius: 5
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            padding: 20
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#f0f2f5'
                        },
                        ticks: {
                            callback: function(value) {
                                return '৳' + value + 'L';
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }
});
</script>

@include('layouts.partials.footer')