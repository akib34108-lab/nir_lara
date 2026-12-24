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
                <span class="badge {{ $roleAccessConfigured ? 'badge-success' : 'badge-warning' }} p-2">
                    <i class="mdi {{ $roleAccessConfigured ? 'mdi-shield-check' : 'mdi-alert-outline' }} mr-1"></i>
                    {{ $roleAccessConfigured ? 'Role-Based Access Configured' : 'Access Control Needs Setup' }}
                </span>
                <span class="badge badge-primary p-2 ml-2">
                    <i class="mdi mdi-calendar mr-1"></i>
                    {{ now()->format('d M Y') }}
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
                                <h2 class="mb-2 font-weight-bold">{{ number_format($userCount) }}</h2>
                                <p class="mb-0">Registered accounts</p>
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
                                <h2 class="mb-2 font-weight-bold">{{ number_format($roleCount) }}</h2>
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
                                <h2 class="mb-2 font-weight-bold">{{ number_format($permissionCount) }}</h2>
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
                                <p class="mb-2">Email Verified</p>
                                <h2 class="mb-2 font-weight-bold">{{ number_format($verifiedUsers) }}</h2>
                                <p class="mb-0">{{ number_format($emailVerificationRate, 1) }}% of accounts</p>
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
                                <h4 class="card-title mb-1">User Access Overview</h4>
                                <p class="text-muted mb-0">Email verification and role assignment</p>
                            </div>
                            <i class="mdi mdi-account-multiple-outline overview-icon"></i>
                        </div>

                        <div class="row text-center">
                            <div class="col-4 border-right">
                                <h2 class="text-primary font-weight-bold">{{ number_format($usersWithRoles) }}</h2>
                                <p class="text-muted mb-0">With roles</p>
                            </div>
                            <div class="col-4 border-right">
                                <h2 class="text-warning font-weight-bold">{{ number_format($usersWithoutRoles) }}</h2>
                                <p class="text-muted mb-0">No role</p>
                            </div>
                            <div class="col-4">
                                <h2 class="text-danger font-weight-bold">{{ number_format($unverifiedUsers) }}</h2>
                                <p class="text-muted mb-0">Unverified</p>
                            </div>
                        </div>

                        <hr>

                        <h6 class="font-weight-bold mb-3">Email Verification</h6>

                        <div class="progress progress-lg mb-3">
                            <div class="progress-bar bg-success" style="width:{{ $emailVerificationRate }}%"></div>
                            <div class="progress-bar bg-warning" style="width:{{ $emailUnverifiedRate }}%"></div>
                        </div>

                        <div class="d-flex justify-content-between flex-wrap">
                            <small><span class="text-success">●</span> Verified {{ number_format($emailVerificationRate, 1) }}%</small>
                            <small><span class="text-warning">●</span> Unverified {{ number_format($emailUnverifiedRate, 1) }}%</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-5 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">Role Distribution</h4>
                        <p class="text-muted mb-3">Users assigned to each role</p>

                        @php($roleBarColors = ['danger', 'primary', 'info', 'warning', 'success'])
                        @forelse ($roleDistribution as $index => $role)
                            <div class="role-item {{ $loop->last ? 'mb-0' : '' }}">
                                <div class="d-flex justify-content-between mb-2">
                                    <span>{{ $role['name'] }}</span>
                                    <strong>{{ number_format($role['users']) }}</strong>
                                </div>
                                <div class="progress progress-md">
                                    <div class="progress-bar bg-{{ $roleBarColors[$index % count($roleBarColors)] }}"
                                         style="width:{{ $role['percentage'] }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-muted mb-0">No roles have been configured yet.</p>
                        @endforelse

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
                            @forelse ($permissionGroups as $group)
                                <div class="col-6 col-md-4 mb-4">
                                    <div class="permission-box">
                                        <i class="mdi {{ $group['icon'] }} text-{{ $group['color'] }}"></i>
                                        <h5>{{ number_format($group['count']) }}</h5>
                                        <small>{{ $group['label'] }}</small>
                                    </div>
                                </div>
                            @empty
                                <div class="col-12">
                                    <p class="text-muted mb-0">No permissions have been configured yet.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-5 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">Quick Actions</h4>
                        <p class="text-muted">Manage system access easily</p>

                        @can('users-list')
                            <a href="{{ route('users-list.index') }}" class="quick-action">
                                <div class="quick-action-icon bg-primary-light">
                                    <i class="mdi mdi-account-group text-primary"></i>
                                </div>
                                <div>
                                    <h6>Manage User Accounts</h6>
                                    <small>Review accounts and assigned roles</small>
                                </div>
                                <i class="mdi mdi-chevron-right ml-auto"></i>
                            </a>
                        @endcan

                        @can('roles-create')
                            <a href="{{ route('roles.create') }}" class="quick-action">
                                <div class="quick-action-icon bg-info-light">
                                    <i class="mdi mdi-account-key text-info"></i>
                                </div>
                                <div>
                                    <h6>Create New Role</h6>
                                    <small>Define role access</small>
                                </div>
                                <i class="mdi mdi-chevron-right ml-auto"></i>
                            </a>
                        @endcan

                        @can('permissions-list')
                            <a href="{{ route('permissions.index') }}" class="quick-action">
                                <div class="quick-action-icon bg-success-light">
                                    <i class="mdi mdi-shield-plus text-success"></i>
                                </div>
                                <div>
                                    <h6>Manage Permissions</h6>
                                    <small>Review available access permissions</small>
                                </div>
                                <i class="mdi mdi-chevron-right ml-auto"></i>
                            </a>
                        @endcan

                        @can('users-edit')
                            <a href="{{ route('users-list.index') }}" class="quick-action">
                                <div class="quick-action-icon bg-warning-light">
                                    <i class="mdi mdi-account-switch text-warning"></i>
                                </div>
                                <div>
                                    <h6>Assign Roles</h6>
                                    <small>Manage roles assigned to users</small>
                                </div>
                                <i class="mdi mdi-chevron-right ml-auto"></i>
                            </a>
                        @endcan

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
                            @can('users-list')
                                <a href="{{ route('users-list.index') }}" class="text-primary">View All</a>
                            @endcan
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Assigned Roles</th>
                                        <th>Email Verification</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($recentUsers as $user)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="user-avatar {{ ['', 'avatar-blue', 'avatar-orange', 'avatar-purple'][$loop->index % 4] }}">
                                                        {{ strtoupper(substr($user->name, 0, 2)) }}
                                                    </div>
                                                    <div>
                                                        <strong>{{ $user->name }}</strong>
                                                        <small class="d-block text-muted">{{ $user->email }}</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>{{ $user->roles->isNotEmpty() ? $user->roles->pluck('name')->join(', ') : 'No role assigned' }}</td>
                                            <td>
                                                <span class="badge {{ $user->email_verified_at ? 'badge-success' : 'badge-warning' }}">
                                                    {{ $user->email_verified_at ? 'Verified' : 'Unverified' }}
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-muted py-4">
                                                No user accounts have been created yet.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-5 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">Recent Account & Access Changes</h4>

                        <div class="activity-list">
                            @forelse ($activities as $activity)
                                <div class="activity-item">
                                    <div class="activity-dot {{ $activity['color'] }}"></div>
                                    <div>
                                        <h6>{{ $activity['title'] }}</h6>
                                        <p class="text-muted mb-1">{{ $activity['description'] }}</p>
                                        <small>{{ $activity['date'] ?? 'Date unavailable' }}</small>
                                    </div>
                                </div>
                            @empty
                                <p class="text-muted mb-0">No recent account or access records.</p>
                            @endforelse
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
