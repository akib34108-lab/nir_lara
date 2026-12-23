@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')

<div class="main-panel">
    <div class="content-wrapper">

        {{-- Welcome Section --}}
        <div class="row mb-4">
            <div class="col-md-8">
                <h3 class="font-weight-bold">
                    Welcome {{ Auth::check() ? Auth::user()->name : 'Admin' }}
                </h3>
                <p class="text-muted mb-0">
                    Manage users, roles, permissions and system access from one place.
                </p>
            </div>

            <div class="col-md-4 text-md-right mt-3 mt-md-0">
                <span class="badge badge-success p-2">
                    <i class="mdi mdi-shield-check mr-1"></i>
                    System Secure
                </span>
                <span class="badge badge-primary p-2 ml-2">
                    <i class="mdi mdi-calendar mr-1"></i>
                    {{ date('d M Y') }}
                </span>
            </div>
        </div>

        {{-- Statistics Cards --}}
        <div class="row">

            <div class="col-md-3 grid-margin stretch-card">
                <div class="card card-tale">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="mb-2">Total Users</p>
                                <h2 class="mb-2 font-weight-bold">248</h2>
                                <p class="mb-0">+12 this month</p>
                            </div>
                            <div class="system-icon">
                                <i class="mdi mdi-account-group"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3 grid-margin stretch-card">
                <div class="card card-dark-blue">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="mb-2">Total Roles</p>
                                <h2 class="mb-2 font-weight-bold">12</h2>
                                <p class="mb-0">Configured roles</p>
                            </div>
                            <div class="system-icon">
                                <i class="mdi mdi-account-key"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3 grid-margin stretch-card">
                <div class="card card-light-blue">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="mb-2">Permissions</p>
                                <h2 class="mb-2 font-weight-bold">86</h2>
                                <p class="mb-0">Available permissions</p>
                            </div>
                            <div class="system-icon">
                                <i class="mdi mdi-shield-lock"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3 grid-margin stretch-card">
                <div class="card card-light-danger">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="mb-2">Active Users</p>
                                <h2 class="mb-2 font-weight-bold">231</h2>
                                <p class="mb-0">93% active accounts</p>
                            </div>
                            <div class="system-icon">
                                <i class="mdi mdi-account-check"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        {{-- User & Role Overview --}}
        <div class="row">

            <div class="col-md-7 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div>
                                <h4 class="card-title mb-1">User Management Overview</h4>
                                <p class="text-muted mb-0">Account status summary</p>
                            </div>
                            <i class="mdi mdi-account-multiple-outline overview-icon"></i>
                        </div>

                        <div class="row text-center">
                            <div class="col-4 border-right">
                                <h2 class="text-primary font-weight-bold">231</h2>
                                <p class="text-muted mb-0">Active</p>
                            </div>
                            <div class="col-4 border-right">
                                <h2 class="text-warning font-weight-bold">12</h2>
                                <p class="text-muted mb-0">Inactive</p>
                            </div>
                            <div class="col-4">
                                <h2 class="text-danger font-weight-bold">5</h2>
                                <p class="text-muted mb-0">Suspended</p>
                            </div>
                        </div>

                        <hr>

                        <h6 class="font-weight-bold mb-3">Account Status</h6>

                        <div class="progress progress-lg mb-3">
                            <div class="progress-bar bg-success" style="width:93%"></div>
                            <div class="progress-bar bg-warning" style="width:5%"></div>
                            <div class="progress-bar bg-danger" style="width:2%"></div>
                        </div>

                        <div class="d-flex justify-content-between flex-wrap">
                            <small><span class="text-success">●</span> Active 93%</small>
                            <small><span class="text-warning">●</span> Inactive 5%</small>
                            <small><span class="text-danger">●</span> Suspended 2%</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-5 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">Role Distribution</h4>
                        <p class="text-muted mb-3">Users assigned to each role</p>

                        <div class="role-item">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Super Admin</span>
                                <strong>2</strong>
                            </div>
                            <div class="progress progress-md">
                                <div class="progress-bar bg-danger" style="width:15%"></div>
                            </div>
                        </div>

                        <div class="role-item">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Admin</span>
                                <strong>8</strong>
                            </div>
                            <div class="progress progress-md">
                                <div class="progress-bar bg-primary" style="width:45%"></div>
                            </div>
                        </div>

                        <div class="role-item">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Project Manager</span>
                                <strong>15</strong>
                            </div>
                            <div class="progress progress-md">
                                <div class="progress-bar bg-info" style="width:65%"></div>
                            </div>
                        </div>

                        <div class="role-item">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Accountant</span>
                                <strong>6</strong>
                            </div>
                            <div class="progress progress-md">
                                <div class="progress-bar bg-warning" style="width:35%"></div>
                            </div>
                        </div>

                        <div class="role-item mb-0">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Other Roles</span>
                                <strong>217</strong>
                            </div>
                            <div class="progress progress-md">
                                <div class="progress-bar bg-success" style="width:90%"></div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

        </div>

        {{-- Permission Overview & Quick Actions --}}
        <div class="row">

            <div class="col-md-7 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">Permission Overview</h4>
                        <p class="text-muted">Permission groups configured in the system</p>

                        <div class="row permission-grid">

                            <div class="col-6 col-md-4 mb-4">
                                <div class="permission-box">
                                    <i class="mdi mdi-folder-multiple text-primary"></i>
                                    <h5>18</h5>
                                    <small>Project</small>
                                </div>
                            </div>

                            <div class="col-6 col-md-4 mb-4">
                                <div class="permission-box">
                                    <i class="mdi mdi-account-group text-info"></i>
                                    <h5>14</h5>
                                    <small>HR & Employee</small>
                                </div>
                            </div>

                            <div class="col-6 col-md-4 mb-4">
                                <div class="permission-box">
                                    <i class="mdi mdi-cash-multiple text-success"></i>
                                    <h5>16</h5>
                                    <small>Finance</small>
                                </div>
                            </div>

                            <div class="col-6 col-md-4 mb-4">
                                <div class="permission-box">
                                    <i class="mdi mdi-warehouse text-warning"></i>
                                    <h5>12</h5>
                                    <small>Inventory</small>
                                </div>
                            </div>

                            <div class="col-6 col-md-4 mb-4">
                                <div class="permission-box">
                                    <i class="mdi mdi-cart-outline text-danger"></i>
                                    <h5>10</h5>
                                    <small>Procurement</small>
                                </div>
                            </div>

                            <div class="col-6 col-md-4 mb-4">
                                <div class="permission-box">
                                    <i class="mdi mdi-chart-box text-primary"></i>
                                    <h5>16</h5>
                                    <small>Reports</small>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-5 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">Quick Actions</h4>
                        <p class="text-muted">Manage system access easily</p>

                        <a href="#" class="quick-action">
                            <div class="quick-action-icon bg-primary-light">
                                <i class="mdi mdi-account-plus text-primary"></i>
                            </div>
                            <div>
                                <h6>Add New User</h6>
                                <small>Create a system account</small>
                            </div>
                            <i class="mdi mdi-chevron-right ml-auto"></i>
                        </a>

                        <a href="#" class="quick-action">
                            <div class="quick-action-icon bg-info-light">
                                <i class="mdi mdi-account-key text-info"></i>
                            </div>
                            <div>
                                <h6>Create New Role</h6>
                                <small>Define a new user role</small>
                            </div>
                            <i class="mdi mdi-chevron-right ml-auto"></i>
                        </a>

                        <a href="#" class="quick-action">
                            <div class="quick-action-icon bg-success-light">
                                <i class="mdi mdi-shield-plus text-success"></i>
                            </div>
                            <div>
                                <h6>Manage Permissions</h6>
                                <small>Configure access permissions</small>
                            </div>
                            <i class="mdi mdi-chevron-right ml-auto"></i>
                        </a>

                        <a href="#" class="quick-action">
                            <div class="quick-action-icon bg-warning-light">
                                <i class="mdi mdi-account-switch text-warning"></i>
                            </div>
                            <div>
                                <h6>Assign Roles</h6>
                                <small>Assign roles to users</small>
                            </div>
                            <i class="mdi mdi-chevron-right ml-auto"></i>
                        </a>

                    </div>
                </div>
            </div>

        </div>

        {{-- Recent Users & Activities --}}
        <div class="row">

            <div class="col-md-7 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4 class="card-title mb-0">Recently Added Users</h4>
                            <a href="#" class="text-primary">View All</a>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Role</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="user-avatar">JD</div>
                                                <div>
                                                    <strong>John Doe</strong>
                                                    <small class="d-block text-muted">john@example.com</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>Admin</td>
                                        <td><span class="badge badge-success">Active</span></td>
                                    </tr>

                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="user-avatar avatar-blue">SA</div>
                                                <div>
                                                    <strong>Sarah Ahmed</strong>
                                                    <small class="d-block text-muted">sarah@example.com</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>Accountant</td>
                                        <td><span class="badge badge-success">Active</span></td>
                                    </tr>

                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="user-avatar avatar-orange">MR</div>
                                                <div>
                                                    <strong>Michael Roy</strong>
                                                    <small class="d-block text-muted">michael@example.com</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>Project Manager</td>
                                        <td><span class="badge badge-warning">Inactive</span></td>
                                    </tr>

                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="user-avatar avatar-purple">AK</div>
                                                <div>
                                                    <strong>Alex Khan</strong>
                                                    <small class="d-block text-muted">alex@example.com</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>HR Manager</td>
                                        <td><span class="badge badge-success">Active</span></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-5 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">Recent System Activities</h4>

                        <div class="activity-list">

                            <div class="activity-item">
                                <div class="activity-dot bg-primary"></div>
                                <div>
                                    <h6>New role created</h6>
                                    <p class="text-muted mb-1">Site Supervisor role was created.</p>
                                    <small>10 minutes ago</small>
                                </div>
                            </div>

                            <div class="activity-item">
                                <div class="activity-dot bg-success"></div>
                                <div>
                                    <h6>Role assigned</h6>
                                    <p class="text-muted mb-1">Admin assigned a role to a new user.</p>
                                    <small>1 hour ago</small>
                                </div>
                            </div>

                            <div class="activity-item">
                                <div class="activity-dot bg-warning"></div>
                                <div>
                                    <h6>Permission updated</h6>
                                    <p class="text-muted mb-1">Project permissions were modified.</p>
                                    <small>3 hours ago</small>
                                </div>
                            </div>

                            <div class="activity-item">
                                <div class="activity-dot bg-danger"></div>
                                <div>
                                    <h6>User account suspended</h6>
                                    <p class="text-muted mb-1">A user account was suspended.</p>
                                    <small>Yesterday</small>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>

        </div>

        {{-- Security Notice --}}
        <div class="row">
            <div class="col-md-12 grid-margin stretch-card">
                <div class="card security-card">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="security-icon mr-3">
                                <i class="mdi mdi-shield-check"></i>
                            </div>
                            <div>
                                <h5 class="font-weight-bold mb-1">System Access Control</h5>
                                <p class="text-muted mb-0">
                                    Review user roles and permissions regularly to maintain
                                    secure access across your Nirmanic system.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

<style>
    .system-icon {
        font-size: 42px;
        opacity: .75;
    }

    .overview-icon {
        font-size: 35px;
        color: #4B49AC;
    }

    .role-item {
        margin-bottom: 22px;
    }

    .permission-box {
        text-align: center;
        padding: 18px 8px;
        background: #f8f9fc;
        border-radius: 10px;
        transition: all .2s ease;
    }

    .permission-box:hover {
        background: #eef0ff;
        transform: translateY(-3px);
    }

    .permission-box i {
        font-size: 30px;
        display: block;
        margin-bottom: 8px;
    }

    .permission-box h5 {
        font-weight: 700;
        margin-bottom: 3px;
    }

    .permission-box small {
        color: #6c757d;
    }

    .quick-action {
        display: flex;
        align-items: center;
        padding: 13px 10px;
        border-bottom: 1px solid #f1f1f1;
        text-decoration: none !important;
        color: inherit;
        transition: background .2s ease;
    }

    .quick-action:hover {
        background: #f8f9fc;
    }

    .quick-action:last-child {
        border-bottom: 0;
    }

    .quick-action-icon {
        width: 42px;
        height: 42px;
        border-radius: 9px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        margin-right: 13px;
    }

    .bg-primary-light { background: #eeeeff; }
    .bg-info-light { background: #e5f7ff; }
    .bg-success-light { background: #e5f8ef; }
    .bg-warning-light { background: #fff5df; }

    .quick-action h6 {
        margin-bottom: 3px;
        font-weight: 600;
    }

    .quick-action small {
        color: #8c8c8c;
    }

    .user-avatar {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: #eeeeff;
        color: #4B49AC;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        margin-right: 10px;
        flex-shrink: 0;
    }

    .avatar-blue {
        background: #e5f7ff;
        color: #17a2b8;
    }

    .avatar-orange {
        background: #fff1e5;
        color: #fd7e14;
    }

    .avatar-purple {
        background: #f2e9ff;
        color: #7952b3;
    }

    .activity-list {
        position: relative;
        padding-left: 8px;
    }

    .activity-item {
        display: flex;
        position: relative;
        padding-bottom: 23px;
    }

    .activity-item:last-child {
        padding-bottom: 0;
    }

    .activity-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        margin: 5px 14px 0 0;
        flex-shrink: 0;
    }

    .activity-item h6 {
        font-weight: 600;
        margin-bottom: 4px;
    }

    .activity-item small {
        color: #999;
    }

    .security-card {
        background: #f8f9ff;
        border-left: 4px solid #4B49AC;
    }

    .security-icon {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: #e9eaff;
        color: #4B49AC;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 27px;
        flex-shrink: 0;
    }

    @media (max-width: 767px) {
        .system-icon {
            font-size: 32px;
        }

        .permission-box {
            padding: 14px 5px;
        }
    }
</style>

@include('layouts.partials.footer')
