@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')

<style>
    .profile-view-page {
        padding: 10px 5px 25px;
    }

    .profile-page-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 25px;
        padding: 0 5px 20px;
        border-bottom: 1px solid #eee;
    }

    .profile-page-heading h3 {
        font-size: 25px;
        font-weight: 700;
        color: #222;
        margin-bottom: 7px;
    }

    .profile-page-heading p {
        color: #777;
        margin-bottom: 0;
        font-size: 14px;
    }

    .profile-summary-card,
    .profile-details-card {
        background: #fff;
        border: 1px solid #eee;
        border-radius: 10px;
        box-shadow: 0 2px 12px rgba(0, 0, 0, .05);
    }

    .profile-summary-card {
        padding: 30px 20px;
        text-align: center;
        height: 100%;
    }

    .profile-avatar {
        width: 135px;
        height: 135px;
        margin: 0 auto 20px;
        border-radius: 50%;
        background: linear-gradient(135deg, #e9dcff, #c5a7ff);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #7138e8;
        font-size: 48px;
        font-weight: 700;
        border: 5px solid #fff;
        box-shadow: 0 0 0 4px #eee5ff;
    }

    .profile-summary-card h4 {
        font-size: 21px;
        font-weight: 600;
        color: #222;
        margin-bottom: 7px;
        word-break: break-word;
    }

    .profile-role-summary {
        color: #7138e8;
        font-size: 14px;
        font-weight: 600;
        margin-bottom: 15px;
    }

    .profile-status {
        display: inline-block;
        padding: 6px 17px;
        border-radius: 30px;
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 22px;
    }

    .profile-meta {
        border-top: 1px solid #eee;
        padding-top: 20px;
        text-align: left;
    }

    .profile-meta-item {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 17px;
        font-size: 13px;
    }

    .profile-meta-item span:first-child {
        color: #777;
    }

    .profile-meta-item span:last-child {
        color: #222;
        font-weight: 600;
        text-align: right;
        word-break: break-word;
    }

    .profile-details-card {
        padding: 22px 25px;
        min-height: 100%;
    }

    .profile-detail-tabs {
        border-bottom: 1px solid #eee;
        gap: 5px;
        flex-wrap: wrap;
    }

    .profile-detail-tabs .nav-link {
        color: #777;
        font-size: 13px;
        font-weight: 600;
        padding: 13px 16px;
        border: none;
        border-bottom: 3px solid transparent;
        border-radius: 0;
    }

    .profile-detail-tabs .nav-link:hover {
        color: #7138e8;
        background: #faf8ff;
    }

    .profile-detail-tabs .nav-link.active {
        color: #7138e8;
        background: transparent;
        border: none;
        border-bottom: 3px solid #7138e8;
    }

    .profile-tab-content {
        padding-top: 25px;
        min-height: 350px;
    }

    .profile-card-title {
        font-size: 17px;
        font-weight: 700;
        color: #222;
        margin-bottom: 20px;
    }

    .profile-info-row {
        display: flex;
        align-items: center;
        padding: 12px 0;
        border-bottom: 1px solid #eee;
        gap: 15px;
    }

    .profile-info-row:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .profile-info-icon {
        width: 38px;
        height: 38px;
        min-width: 38px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f0e8ff;
        color: #7138e8;
        border-radius: 7px;
        font-size: 17px;
    }

    .profile-info-label {
        color: #555;
        font-size: 13px;
    }

    .profile-info-value {
        margin-left: auto;
        text-align: right;
        color: #222;
        font-size: 13px;
        font-weight: 600;
        word-break: break-word;
        max-width: 55%;
    }

    @media (max-width: 767px) {
        .profile-details-card {
            padding: 18px 15px;
        }

        .profile-info-row {
            flex-wrap: wrap;
        }

        .profile-info-value {
            max-width: 60%;
        }
    }
</style>

<div class="main-panel">
    <div class="content-wrapper">
        <div class="profile-view-page">
            <div class="profile-page-heading">
                <div>
                    <h3>My Profile</h3>
                    <p>View your account details and access roles.</p>
                </div>
                <a href="{{ route('home') }}" class="btn btn-light">
                    <i class="ti-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <div class="row">
                <div class="col-lg-4 col-md-5 mb-4">
                    <div class="profile-summary-card">
                        <div class="profile-avatar">
                            {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                        </div>
                        <h4>{{ $user->name }}</h4>
                        <div class="profile-role-summary">
                            {{ $user->roles->isNotEmpty() ? $user->roles->pluck('name')->join(', ') : 'No role assigned' }}
                        </div>
                        @if ($user->hasVerifiedEmail())
                            <span class="profile-status badge badge-success">Verified account</span>
                        @else
                            <span class="profile-status badge badge-warning">Email not verified</span>
                        @endif

                        <div class="profile-meta">
                            <div class="profile-meta-item">
                                <span><i class="ti-id-badge mr-2"></i> Account ID</span>
                                <span>#{{ $user->id }}</span>
                            </div>
                            <div class="profile-meta-item">
                                <span><i class="ti-calendar mr-2"></i> Member Since</span>
                                <span>{{ $user->created_at?->format('d M, Y') ?? 'N/A' }}</span>
                            </div>
                            <div class="profile-meta-item mb-0">
                                <span><i class="ti-time mr-2"></i> Last Updated</span>
                                <span>{{ $user->updated_at?->format('d M, Y') ?? 'N/A' }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8 col-md-7">
                    <div class="profile-details-card">
                        <ul class="nav nav-tabs profile-detail-tabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" data-toggle="tab" href="#profile-account" role="tab">
                                    <i class="ti-user mr-2"></i> Account Information
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-toggle="tab" href="#profile-access" role="tab">
                                    <i class="ti-lock mr-2"></i> Access Information
                                </a>
                            </li>
                        </ul>

                        <div class="tab-content profile-tab-content">
                            <div class="tab-pane fade show active" id="profile-account" role="tabpanel">
                                <h5 class="profile-card-title">
                                    <i class="ti-user mr-2"></i> Personal Information
                                </h5>
                                <div class="profile-info-row">
                                    <div class="profile-info-icon"><i class="ti-user"></i></div>
                                    <div class="profile-info-label">Full Name</div>
                                    <div class="profile-info-value">{{ $user->name }}</div>
                                </div>
                                <div class="profile-info-row">
                                    <div class="profile-info-icon"><i class="ti-email"></i></div>
                                    <div class="profile-info-label">Email Address</div>
                                    <div class="profile-info-value">{{ $user->email }}</div>
                                </div>
                                <div class="profile-info-row">
                                    <div class="profile-info-icon"><i class="ti-check-box"></i></div>
                                    <div class="profile-info-label">Email Verification</div>
                                    <div class="profile-info-value">
                                        {{ $user->hasVerifiedEmail() ? 'Verified' : 'Not verified' }}
                                    </div>
                                </div>
                                <div class="profile-info-row">
                                    <div class="profile-info-icon"><i class="ti-calendar"></i></div>
                                    <div class="profile-info-label">Member Since</div>
                                    <div class="profile-info-value">{{ $user->created_at?->format('d M, Y') ?? 'N/A' }}</div>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="profile-access" role="tabpanel">
                                <h5 class="profile-card-title">
                                    <i class="ti-lock mr-2"></i> Roles &amp; Access
                                </h5>
                                <div class="profile-info-row">
                                    <div class="profile-info-icon"><i class="ti-id-badge"></i></div>
                                    <div class="profile-info-label">Assigned Roles</div>
                                    <div class="profile-info-value">
                                        @forelse ($user->roles as $role)
                                            <span class="badge badge-info mb-1">{{ $role->name }}</span>
                                        @empty
                                            <span class="text-muted">No role assigned</span>
                                        @endforelse
                                    </div>
                                </div>
                                <div class="profile-info-row">
                                    <div class="profile-info-icon"><i class="ti-shield"></i></div>
                                    <div class="profile-info-label">Role Count</div>
                                    <div class="profile-info-value">
                                        {{ $user->roles->count() }} {{ $user->roles->count() === 1 ? 'role' : 'roles' }}
                                    </div>
                                </div>
                                <div class="profile-info-row">
                                    <div class="profile-info-icon"><i class="ti-time"></i></div>
                                    <div class="profile-info-label">Last Updated</div>
                                    <div class="profile-info-value">{{ $user->updated_at?->format('d M, Y') ?? 'N/A' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@include('layouts.partials.footer')
