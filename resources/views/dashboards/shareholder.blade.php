
@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')

<style>
    .shareholder-dashboard {
        background: #f5f7fb;
        padding: 25px;
        min-height: 100vh;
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
        font-weight: 700;
        color: #172b4d;
        margin-bottom: 6px;
    }

    .dashboard-heading p {
        color: #8492a6;
        margin: 0;
    }

    .dashboard-card {
        background: #fff;
        border-radius: 12px;
        padding: 22px;
        height: 100%;
        border: 1px solid #edf0f5;
        box-shadow: 0 3px 15px rgba(20, 40, 80, .04);
    }

    .stat-card {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
    }

    .stat-card h3 {
        font-size: 25px;
        font-weight: 700;
        color: #172b4d;
        margin: 12px 0 5px;
    }

    .stat-card p {
        color: #8492a6;
        font-size: 13px;
        margin: 0;
    }

    .stat-icon {
        width: 45px;
        height: 45px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 21px;
    }

    .icon-blue { background: #e9f1ff; color: #3973d6; }
    .icon-green { background: #e6f7ef; color: #20a36b; }
    .icon-orange { background: #fff2e5; color: #ed9135; }
    .icon-purple { background: #f1ebff; color: #8257d8; }

    .section-title {
        font-size: 17px;
        font-weight: 700;
        color: #172b4d;
        margin-bottom: 5px;
    }

    .section-subtitle {
        font-size: 13px;
        color: #8492a6;
        margin-bottom: 20px;
    }

    .investment-banner {
        background: linear-gradient(115deg, #172b4d, #254d79);
        color: #fff;
        border-radius: 14px;
        padding: 28px;
        position: relative;
        overflow: hidden;
    }

    .investment-banner h2 {
        color: #fff;
        font-size: 30px;
        font-weight: 700;
        margin: 10px 0;
    }

    .investment-banner p {
        color: #c6d5e8;
        margin-bottom: 5px;
    }

    .investment-banner .banner-icon {
        font-size: 75px;
        color: rgba(255,255,255,.12);
    }

    .progress {
        height: 9px;
        border-radius: 10px;
        background: #edf0f5;
    }

    .progress-bar {
        border-radius: 10px;
    }

    .project-image {
        height: 155px;
        width: 100%;
        object-fit: cover;
        border-radius: 9px;
        margin-bottom: 15px;
    }

    .project-status {
        font-size: 11px;
        font-weight: 600;
        padding: 5px 10px;
        border-radius: 20px;
    }

    .status-planning { background: #e9f1ff; color: #3973d6; }
    .status-active { background: #e6f7ef; color: #168653; }
    .status-on-hold { background: #fff3df; color: #d58a22; }
    .status-completed { background: #e6f7ef; color: #168653; }
    .status-cancelled { background: #ffe9e9; color: #d94c4c; }
    .status-unknown { background: #edf0f5; color: #526179; }

    .ownership-project {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        border-top: 1px solid #edf0f5;
        padding-top: 12px;
        margin-top: 12px;
        color: #526179;
        font-size: 13px;
    }

    .table thead th {
        color: #8492a6;
        font-size: 12px;
        font-weight: 600;
        border-top: 0;
        border-bottom: 1px solid #edf0f5;
        white-space: nowrap;
    }

    .table tbody td {
        color: #526179;
        font-size: 13px;
        vertical-align: middle;
    }

    .payment-status {
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
    }

    .paid { background: #e6f7ef; color: #168653; }
    .pending { background: #fff3df; color: #d58a22; }
    .overdue { background: #ffe9e9; color: #d94c4c; }

    .activity-item {
        display: flex;
        gap: 12px;
        padding-bottom: 18px;
        position: relative;
    }

    .activity-item:not(:last-child):before {
        content: '';
        position: absolute;
        left: 16px;
        top: 35px;
        height: calc(100% - 25px);
        border-left: 1px dashed #dce2eb;
    }

    .activity-icon {
        width: 34px;
        height: 34px;
        min-width: 34px;
        border-radius: 50%;
        display: flex;
        justify-content: center;
        align-items: center;
        background: #e9f1ff;
        color: #3973d6;
    }

    .activity-item h6 {
        font-size: 13px;
        font-weight: 600;
        color: #344563;
        margin-bottom: 4px;
    }

    .activity-item p {
        font-size: 12px;
        color: #8492a6;
        margin-bottom: 3px;
    }

    .activity-item small {
        font-size: 11px;
        color: #a0aaba;
    }

    .info-label {
        font-size: 12px;
        color: #8492a6;
        margin-bottom: 5px;
    }

    .info-value {
        color: #172b4d;
        font-size: 15px;
        font-weight: 600;
    }

    @media(max-width: 767px) {
        .shareholder-dashboard {
            padding: 15px;
        }

        .investment-banner h2 {
            font-size: 24px;
        }
    }
</style>

<div class="content-wrapper shareholder-dashboard">

    <!-- Dashboard Heading -->
    <div class="dashboard-heading">
        <div>
            <h3>Shareholder Management Overview</h3>
            <p>Live investment, ownership and project information.</p>
        </div>

        <div>
            <span class="text-muted small">
                <i class="mdi mdi-calendar mr-1"></i>
                {{ now()->format('d F Y') }}
            </span>
        </div>
    </div>

    <!-- Investment Banner -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="investment-banner">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <p class="text-uppercase small font-weight-bold">
                            Total Investment Portfolio
                        </p>

                        <h2>৳ {{ number_format((float) $totalCommitment, 2) }}</h2>

                        <p>Your total investment across all projects</p>

                        <div class="mt-3">
                            <span class="badge badge-light text-dark p-2">
                                <i class="mdi mdi-check-circle text-success mr-1"></i>
                                {{ number_format($shareholderCount) }} Registered Shareholders
                            </span>
                        </div>
                    </div>

                    <div class="col-md-4 text-right d-none d-md-block">
                        <i class="mdi mdi-domain banner-icon"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row mb-4">

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="dashboard-card stat-card">
                <div>
                    <p>Total Shares Owned</p>
                    <h3>{{ number_format($totalShares) }} Shares</h3>
                    <p>Across {{ number_format($projects->count()) }} projects</p>
                </div>
                <div class="stat-icon icon-blue">
                    <i class="mdi mdi-home-city-outline"></i>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="dashboard-card stat-card">
                <div>
                    <p>Amount Invested</p>
                    <h3>৳ {{ number_format((float) $amountInvested, 2) }}</h3>
                    <p>{{ number_format($paymentProgress, 2) }}% of commitment received</p>
                </div>
                <div class="stat-icon icon-green">
                    <i class="mdi mdi-wallet-outline"></i>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="dashboard-card stat-card">
                <div>
                    <p>Remaining Installment</p>
                    <h3>৳ {{ number_format((float) $remainingAmount, 2) }}</h3>
                    <p>Outstanding commitments</p>
                </div>
                <div class="stat-icon icon-orange">
                    <i class="mdi mdi-cash-clock"></i>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="dashboard-card stat-card">
                <div>
                    <p>Active Projects</p>
                    <h3>{{ number_format($activeProjects) }} {{ $activeProjects === 1 ? 'Project' : 'Projects' }}</h3>
                    <p>Currently in development</p>
                </div>
                <div class="stat-icon icon-purple">
                    <i class="mdi mdi-office-building-outline"></i>
                </div>
            </div>
        </div>

    </div>

    <!-- Installment and Share Information -->
    <div class="row mb-4">

        <div class="col-lg-7 mb-3">
            <div class="dashboard-card">
                <h4 class="section-title">Investment Payment Progress</h4>
                <p class="section-subtitle">
                    Your overall installment payment summary
                </p>

                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted small">Payment Completed</span>
                    <strong>{{ number_format($paymentProgress, 2) }}%</strong>
                </div>

                <div class="progress mb-3">
                    <div class="progress-bar bg-success" style="width:{{ $paymentProgress }}%"></div>
                </div>

                <div class="row mt-4">
                    <div class="col-6">
                        <p class="info-label">Total Commitment</p>
                        <h5 class="info-value">৳ {{ number_format((float) $totalCommitment, 2) }}</h5>
                    </div>

                    <div class="col-6">
                        <p class="info-label">Paid Amount</p>
                        <h5 class="info-value text-success">৳ {{ number_format((float) $amountInvested, 2) }}</h5>
                    </div>

                    <div class="col-6 mt-3">
                        <p class="info-label">Remaining Amount</p>
                        <h5 class="info-value text-warning">৳ {{ number_format((float) $remainingAmount, 2) }}</h5>
                    </div>

                    <div class="col-6 mt-3">
                        <p class="info-label">Next Installment</p>
                        @if ($nextInstallment)
                            <h5 class="info-value">৳ {{ number_format((float) $nextInstallmentRemaining, 2) }}</h5>
                            <small class="text-muted">
                                Due: {{ $nextInstallment->due_date->format('d F Y') }}
                            </small>
                        @else
                            <h5 class="info-value">—</h5>
                            <small class="text-muted">No upcoming installments</small>
                        @endif
                    </div>
                </div>

                <hr>

                <a href="{{ route('shareholder-payments.index') }}" class="btn btn-primary btn-sm">
                    View Payment History
                    <i class="mdi mdi-arrow-right ml-1"></i>
                </a>
            </div>
        </div>

        <div class="col-lg-5 mb-3">
            <div class="dashboard-card">
                <h4 class="section-title">Share Ownership</h4>
                <p class="section-subtitle">
                    Allocated ownership by project
                </p>

                <div class="text-center py-3">
                    <h2 class="font-weight-bold text-primary mb-1">{{ number_format($totalShares) }}</h2>
                    <p class="text-muted small">Total Shares Allocated</p>
                </div>

                @forelse ($projects as $project)
                    <div class="ownership-project">
                        <span>{{ $project['site']->project_name }}</span>
                        <strong>{{ number_format($project['shares']) }} Shares</strong>
                    </div>
                @empty
                    <p class="text-muted small mb-0">No shareholder allocations recorded yet.</p>
                @endforelse
            </div>
        </div>

    </div>

    <!-- Projects -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="dashboard-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="section-title">Projects with Shareholder Allocations</h4>
                        <p class="section-subtitle mb-0">
                            Live status and construction progress
                        </p>
                    </div>

                    <a href="{{ route('sites.index') }}" class="btn btn-outline-primary btn-sm">
                        View All
                    </a>
                </div>

                <div class="row">
                    @forelse ($projects->take(3) as $project)
                        @php
                            $site = $project['site'];
                            $progress = max(0, min(100, (int) $site->progress));
                        @endphp
                        <div class="col-lg-4 mb-3">
                            <div class="border rounded p-3 h-100">
                                <img src="{{ asset('assets/images/dashboard/people11.svg') }}"
                                     class="project-image"
                                     alt="{{ $site->project_name }}">

                                <div class="d-flex justify-content-between mb-2">
                                    <h5 class="font-weight-bold">{{ $site->project_name }}</h5>
                                    <span class="project-status status-{{ $project['status_class'] }}">
                                        {{ $project['status_label'] }}
                                    </span>
                                </div>

                                <p class="text-muted small">
                                    <i class="mdi mdi-map-marker-outline mr-1"></i>
                                    {{ collect([$site->city, $site->district, $site->country])->filter()->unique()->implode(', ') ?: 'Location not set' }}
                                </p>

                                <div class="d-flex justify-content-between small mb-2">
                                    <span class="text-muted">Construction Progress</span>
                                    <strong>{{ $progress }}%</strong>
                                </div>

                                <div class="progress mb-3">
                                    <div class="progress-bar bg-success" style="width:{{ $progress }}%"></div>
                                </div>

                                <div class="d-flex justify-content-between">
                                    <small class="text-muted">Allocated Flats</small>
                                    <strong>{{ number_format($project['shares']) }}</strong>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <p class="text-muted mb-0">No projects have shareholder allocations yet.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Payment History and Activity -->
    <div class="row mb-4">

        <div class="col-lg-8 mb-3">
            <div class="dashboard-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="section-title">Recent Payments</h4>
                        <p class="section-subtitle mb-0">
                            Latest recorded shareholder payments
                        </p>
                    </div>

                    <a href="{{ route('shareholder-payments.index') }}" class="text-primary small">View All</a>
                </div>

                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Transaction ID</th>
                                <th>Shareholder</th>
                                <th>Project</th>
                                <th>Amount</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($recentPayments as $payment)
                                <tr>
                                    <td>{{ $payment->transaction_reference ?: $payment->payment_reference }}</td>
                                    <td>{{ $payment->shareholder?->name ?? '—' }}</td>
                                    <td>
                                        {{ $payment->agreement?->flat?->floor?->building?->site?->project_name ?? '—' }}
                                    </td>
                                    <td class="font-weight-bold">
                                        ৳ {{ number_format((float) $payment->amount, 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        No payments have been recorded yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="dashboard-card">
                <h4 class="section-title">Recent Activities</h4>
                <p class="section-subtitle">Latest recorded payments and agreements</p>

                @forelse ($activities as $activity)
                    <div class="activity-item">
                        <div class="activity-icon">
                            <i class="mdi {{ $activity['icon'] }}"></i>
                        </div>
                        <div>
                            <h6>{{ $activity['title'] }}</h6>
                            <p>{{ $activity['description'] }}</p>
                            <small>{{ $activity['date'] ?? 'Date unavailable' }}</small>
                        </div>
                    </div>
                @empty
                    <p class="text-muted small mb-0">No recent payment or agreement activity.</p>
                @endforelse
            </div>
        </div>

    </div>

@include('layouts.partials.footer')