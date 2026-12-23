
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
        background: #e6f7ef;
        color: #168653;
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
            <h3>Welcome back, Mr. Rahim!</h3>
            <p>Here's an overview of your investments and projects.</p>
        </div>

        <div>
            <span class="text-muted small">
                <i class="mdi mdi-calendar mr-1"></i>
                23 December 2026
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

                        <h2>৳ 45,00,000</h2>

                        <p>Your total investment across all projects</p>

                        <div class="mt-3">
                            <span class="badge badge-light text-dark p-2">
                                <i class="mdi mdi-check-circle text-success mr-1"></i>
                                Verified Shareholder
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
                    <h3>12 Shares</h3>
                    <p>Across 3 projects</p>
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
                    <h3>৳ 30,00,000</h3>
                    <p>66.67% of commitment</p>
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
                    <h3>৳ 15,00,000</h3>
                    <p>Upcoming payments</p>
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
                    <h3>3 Projects</h3>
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
                    <strong>66.67%</strong>
                </div>

                <div class="progress mb-3">
                    <div class="progress-bar bg-success" style="width:66.67%"></div>
                </div>

                <div class="row mt-4">
                    <div class="col-6">
                        <p class="info-label">Total Commitment</p>
                        <h5 class="info-value">৳ 45,00,000</h5>
                    </div>

                    <div class="col-6">
                        <p class="info-label">Paid Amount</p>
                        <h5 class="info-value text-success">৳ 30,00,000</h5>
                    </div>

                    <div class="col-6 mt-3">
                        <p class="info-label">Remaining Amount</p>
                        <h5 class="info-value text-warning">৳ 15,00,000</h5>
                    </div>

                    <div class="col-6 mt-3">
                        <p class="info-label">Next Installment</p>
                        <h5 class="info-value">৳ 2,50,000</h5>
                        <small class="text-muted">Due: 15 January 2027</small>
                    </div>
                </div>

                <hr>

                <a href="#" class="btn btn-primary btn-sm">
                    View Payment History
                    <i class="mdi mdi-arrow-right ml-1"></i>
                </a>
            </div>
        </div>

        <div class="col-lg-5 mb-3">
            <div class="dashboard-card">
                <h4 class="section-title">Share Ownership</h4>
                <p class="section-subtitle">
                    Your ownership overview
                </p>

                <div class="text-center py-3">
                    <h2 class="font-weight-bold text-primary mb-1">12</h2>
                    <p class="text-muted small">Total Shares Allocated</p>
                </div>

                <div class="d-flex justify-content-between border-top pt-3">
                    <span class="text-muted small">Project A - Green Valley</span>
                    <strong>5 Shares</strong>
                </div>

                <div class="d-flex justify-content-between border-top pt-3 mt-3">
                    <span class="text-muted small">Project B - Sky Residency</span>
                    <strong>4 Shares</strong>
                </div>

                <div class="d-flex justify-content-between border-top pt-3 mt-3">
                    <span class="text-muted small">Project C - Urban Heights</span>
                    <strong>3 Shares</strong>
                </div>
            </div>
        </div>

    </div>

    <!-- Projects -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="dashboard-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="section-title">My Projects</h4>
                        <p class="section-subtitle mb-0">
                            Track the progress of your invested projects
                        </p>
                    </div>

                    <a href="#" class="btn btn-outline-primary btn-sm">
                        View All
                    </a>
                </div>

                <div class="row">

                    <div class="col-lg-4 mb-3">
                        <div class="border rounded p-3 h-100">
                            <img src="{{ asset('assets/images/dashboard/people11.svg') }}"
                                 class="project-image"
                                 alt="Green Valley">

                            <div class="d-flex justify-content-between mb-2">
                                <h5 class="font-weight-bold">Green Valley</h5>
                                <span class="project-status">On Track</span>
                            </div>

                            <p class="text-muted small">
                                <i class="mdi mdi-map-marker-outline mr-1"></i>
                                Chattogram, Bangladesh
                            </p>

                            <div class="d-flex justify-content-between small mb-2">
                                <span class="text-muted">Construction Progress</span>
                                <strong>75%</strong>
                            </div>

                            <div class="progress mb-3">
                                <div class="progress-bar bg-success" style="width:75%"></div>
                            </div>

                            <div class="d-flex justify-content-between">
                                <small class="text-muted">My Shares</small>
                                <strong>5 Shares</strong>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4 mb-3">
                        <div class="border rounded p-3 h-100">
                            <img src="{{ asset('assets/images/dashboard/people11.svg') }}"
                                 class="project-image"
                                 alt="Sky Residency">

                            <div class="d-flex justify-content-between mb-2">
                                <h5 class="font-weight-bold">Sky Residency</h5>
                                <span class="project-status">On Track</span>
                            </div>

                            <p class="text-muted small">
                                <i class="mdi mdi-map-marker-outline mr-1"></i>
                                Dhaka, Bangladesh
                            </p>

                            <div class="d-flex justify-content-between small mb-2">
                                <span class="text-muted">Construction Progress</span>
                                <strong>55%</strong>
                            </div>

                            <div class="progress mb-3">
                                <div class="progress-bar bg-info" style="width:55%"></div>
                            </div>

                            <div class="d-flex justify-content-between">
                                <small class="text-muted">My Shares</small>
                                <strong>4 Shares</strong>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4 mb-3">
                        <div class="border rounded p-3 h-100">
                            <img src="{{ asset('assets/images/dashboard/people11.svg') }}"
                                 class="project-image"
                                 alt="Urban Heights">

                            <div class="d-flex justify-content-between mb-2">
                                <h5 class="font-weight-bold">Urban Heights</h5>
                                <span class="project-status">On Track</span>
                            </div>

                            <p class="text-muted small">
                                <i class="mdi mdi-map-marker-outline mr-1"></i>
                                Chattogram, Bangladesh
                            </p>

                            <div class="d-flex justify-content-between small mb-2">
                                <span class="text-muted">Construction Progress</span>
                                <strong>35%</strong>
                            </div>

                            <div class="progress mb-3">
                                <div class="progress-bar bg-warning" style="width:35%"></div>
                            </div>

                            <div class="d-flex justify-content-between">
                                <small class="text-muted">My Shares</small>
                                <strong>3 Shares</strong>
                            </div>
                        </div>
                    </div>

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
                            Your latest installment transactions
                        </p>
                    </div>

                    <a href="#" class="text-primary small">View All</a>
                </div>

                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Transaction ID</th>
                                <th>Project</th>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr>
                                <td>#INV-2026-015</td>
                                <td>Green Valley</td>
                                <td>20 Dec 2026</td>
                                <td class="font-weight-bold">৳ 2,50,000</td>
                                <td><span class="payment-status paid">Paid</span></td>
                            </tr>

                            <tr>
                                <td>#INV-2026-012</td>
                                <td>Sky Residency</td>
                                <td>15 Nov 2026</td>
                                <td class="font-weight-bold">৳ 2,00,000</td>
                                <td><span class="payment-status paid">Paid</span></td>
                            </tr>

                            <tr>
                                <td>#INV-2026-009</td>
                                <td>Urban Heights</td>
                                <td>15 Oct 2026</td>
                                <td class="font-weight-bold">৳ 1,50,000</td>
                                <td><span class="payment-status paid">Paid</span></td>
                            </tr>

                            <tr>
                                <td>#INV-2027-001</td>
                                <td>Green Valley</td>
                                <td>15 Jan 2027</td>
                                <td class="font-weight-bold">৳ 2,50,000</td>
                                <td><span class="payment-status pending">Upcoming</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="dashboard-card">
                <h4 class="section-title">Recent Activities</h4>
                <p class="section-subtitle">Latest account updates</p>

                <div class="activity-item">
                    <div class="activity-icon">
                        <i class="mdi mdi-cash-check"></i>
                    </div>
                    <div>
                        <h6>Payment Received</h6>
                        <p>Your ৳ 2,50,000 payment was received.</p>
                        <small>20 December 2026</small>
                    </div>
                </div>

                <div class="activity-item">
                    <div class="activity-icon">
                        <i class="mdi mdi-home-city-outline"></i>
                    </div>
                    <div>
                        <h6>Project Progress Updated</h6>
                        <p>Green Valley reached 75% completion.</p>
                        <small>18 December 2026</small>
                    </div>
                </div>

                <div class="activity-item">
                    <div class="activity-icon">
                        <i class="mdi mdi-file-document-outline"></i>
                    </div>
                    <div>
                        <h6>Statement Available</h6>
                        <p>Your monthly investment statement is ready.</p>
                        <small>10 December 2026</small>
                    </div>
                </div>

                <div class="activity-item">
                    <div class="activity-icon">
                        <i class="mdi mdi-bell-outline"></i>
                    </div>
                    <div>
                        <h6>Installment Reminder</h6>
                        <p>Your next installment is due soon.</p>
                        <small>05 December 2026</small>
                    </div>
                </div>
            </div>
        </div>

    </div>



@include('layouts.partials.footer')