
@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')

@php
    $shareholderStatuses = [
        1 => 'Active',
        2 => 'Inactive',
        3 => 'Pending',
        4 => 'Suspended',
    ];

    $statusColors = [
        1 => 'success',
        2 => 'secondary',
        3 => 'warning',
        4 => 'danger',
    ];

    $shareholderStatus = $shareholderStatuses[$share_holder->status] ?? 'Unknown';
    $statusColor = $statusColors[$share_holder->status] ?? 'secondary';

    $totalFlats = $share_holder->flats->count();
    $totalAgreements = $share_holder->investmentAgreements->count();
    //$totalPayments = $share_holder->payments->count();
@endphp

<style>
    .shareholder-view-page {
        padding: 10px 5px 25px;
    }

    .shareholder-page-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 25px;
        padding: 0 5px 20px;
        border-bottom: 1px solid #eee;
    }

    .shareholder-page-heading h3 {
        font-size: 25px;
        font-weight: 700;
        color: #222;
        margin-bottom: 7px;
    }

    .shareholder-page-heading p {
        color: #777;
        margin-bottom: 0;
        font-size: 14px;
    }

    .shareholder-profile-card,
    .shareholder-info-card,
    .shareholder-overview-card {
        background: #fff;
        border: 1px solid #eee;
        border-radius: 10px;
        box-shadow: 0 2px 12px rgba(0, 0, 0, .05);
    }

    .shareholder-profile-card {
        padding: 30px 20px;
        text-align: center;
        height: 100%;
    }

    .shareholder-avatar {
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
        overflow: hidden;
    }

    .shareholder-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .shareholder-profile-card h4 {
        font-size: 21px;
        font-weight: 600;
        color: #222;
        margin-bottom: 7px;
        word-break: break-word;
    }

    .shareholder-code {
        color: #7138e8;
        font-size: 14px;
        font-weight: 600;
        margin-bottom: 15px;
    }

    .shareholder-status {
        display: inline-block;
        padding: 6px 17px;
        border-radius: 30px;
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 22px;
    }

    .shareholder-meta {
        border-top: 1px solid #eee;
        padding-top: 20px;
        text-align: left;
    }

    .shareholder-meta-item {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 17px;
        font-size: 13px;
    }

    .shareholder-meta-item span:first-child {
        color: #777;
    }

    .shareholder-meta-item span:last-child {
        color: #222;
        font-weight: 600;
        text-align: right;
        word-break: break-word;
    }

    .shareholder-info-card {
        padding: 22px 25px;
        margin-bottom: 20px;
    }

    .shareholder-card-title {
        font-size: 17px;
        font-weight: 700;
        color: #222;
        margin-bottom: 20px;
    }

    .shareholder-info-row {
        display: flex;
        align-items: center;
        padding: 12px 0;
        border-bottom: 1px solid #eee;
        gap: 15px;
    }

    .shareholder-info-row:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .shareholder-info-icon {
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

    .shareholder-info-label {
        color: #555;
        font-size: 13px;
    }

    .shareholder-info-value {
        margin-left: auto;
        text-align: right;
        color: #222;
        font-size: 13px;
        font-weight: 600;
        word-break: break-word;
        max-width: 55%;
    }

    .shareholder-overview-card {
        padding: 22px 20px;
    }

    .shareholder-overview-item {
        text-align: center;
        padding: 10px 5px;
        border-right: 1px solid #eee;
    }

    .shareholder-overview-item:last-child {
        border-right: none;
    }

    .shareholder-overview-icon {
        width: 38px;
        height: 38px;
        margin: 0 auto 10px;
        border-radius: 8px;
        display: flex;
        justify-content: center;
        align-items: center;
        font-size: 17px;
        color: #fff;
    }

    .shareholder-overview-item h5 {
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 7px;
        color: #555;
    }

    .shareholder-overview-item h3 {
        font-size: 23px;
        font-weight: 700;
        color: #222;
        margin-bottom: 0;
    }

    .shareholder-detail-tabs {
        border-bottom: 1px solid #eee;
        gap: 5px;
        flex-wrap: wrap;
    }

    .shareholder-detail-tabs .nav-link {
        color: #777;
        font-size: 13px;
        font-weight: 600;
        padding: 13px 16px;
        border: none;
        border-bottom: 3px solid transparent;
        border-radius: 0;
    }

    .shareholder-detail-tabs .nav-link:hover {
        color: #7138e8;
        background: #faf8ff;
    }

    .shareholder-detail-tabs .nav-link.active {
        color: #7138e8;
        background: transparent;
        border: none;
        border-bottom: 3px solid #7138e8;
    }

    .shareholder-tab-content {
        padding-top: 25px;
        min-height: 400px;
    }

    .shareholder-tab-content .tab-pane {
        animation: shareholderTabFade .25s ease-in-out;
    }

    @keyframes shareholderTabFade {
        from {
            opacity: 0;
            transform: translateY(5px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @media(max-width: 767px) {
        .shareholder-info-card {
            padding: 18px 15px;
        }

        .shareholder-info-row {
            flex-wrap: wrap;
        }

        .shareholder-info-value {
            max-width: 60%;
        }

        .shareholder-overview-item {
            border-right: none;
            border-bottom: 1px solid #eee;
            margin-bottom: 10px;
        }
    }
</style>

<div class="main-panel">
    <div class="content-wrapper">

        <div class="shareholder-view-page">

            {{-- Page Heading --}}
            <div class="shareholder-page-heading">
                <div>
                    <h3>Shareholder Profile</h3>
                    <p>View and manage shareholder information and details.</p>
                </div>

                <div class="d-flex" style="gap: 10px;">
                    <a href="{{ route('share-holders.index') }}"
                       class="btn btn-light">
                        <i class="ti-arrow-left"></i> Back
                    </a>

                    @can('shareholder-edit')
                        <a href="{{ route('share-holders.edit', $share_holder->id) }}"
                           class="btn btn-light">
                            <i class="ti-pencil"></i> Edit Shareholder
                        </a>
                    @endcan
                </div>
            </div>

            <div class="row">

                {{-- Left: Shareholder Profile --}}
                <div class="col-lg-4 col-md-5 mb-4">
                    <div class="shareholder-profile-card">

                        <div class="shareholder-avatar">
                            @if($share_holder->photo)
                                <img src="{{ asset('storage/' . $share_holder->photo) }}"
                                     alt="{{ $share_holder->name }}">
                            @else
                                {{ strtoupper(mb_substr($share_holder->name, 0, 1)) }}
                            @endif
                        </div>

                        <h4>{{ $share_holder->name }}</h4>

                        <div class="shareholder-code">
                            {{ $share_holder->shareholder_code }}
                        </div>

                        <span class="shareholder-status badge badge-{{ $statusColor }}">
                            {{ $shareholderStatus }}
                        </span>

                        <div class="shareholder-meta">

                            <div class="shareholder-meta-item">
                                <span>
                                    <i class="ti-id-badge mr-2"></i> Shareholder Code
                                </span>
                                <span>{{ $share_holder->shareholder_code }}</span>
                            </div>

                            <div class="shareholder-meta-item">
                                <span>
                                    <i class="ti-calendar mr-2"></i> Member Since
                                </span>
                                <span>
                                    {{ $share_holder->created_at?->format('d M, Y') ?? 'N/A' }}
                                </span>
                            </div>

                            <div class="shareholder-meta-item">
                                <span>
                                    <i class="ti-time mr-2"></i> Last Updated
                                </span>
                                <span>
                                    {{ $share_holder->updated_at?->format('d M, Y') ?? 'N/A' }}
                                </span>
                            </div>

                        </div>
                    </div>
                </div>

                {{-- Right Side --}}
                <div class="col-lg-8 col-md-7">

                    {{-- Overview --}}
                    <div class="shareholder-overview-card mb-4">
                        <div class="row">

                            <div class="col-md-4 col-4">
                                <div class="shareholder-overview-item">
                                    <div class="shareholder-overview-icon"
                                         style="background: #7138e8;">
                                        <i class="ti-home"></i>
                                    </div>
                                    <h5>Total Flats</h5>
                                    <h3>{{ $totalFlats }}</h3>
                                </div>
                            </div>

                            <div class="col-md-4 col-4">
                                <div class="shareholder-overview-item">
                                    <div class="shareholder-overview-icon" style="background: #17a2b8;">
                                        <i class="ti-files"></i>
                                    </div>
                                    <h5>Agreements</h5>
                                    <h3>{{ $totalAgreements }}</h3>
                                </div>
                            </div>
                            {{--
                            <div class="col-md-4 col-4">
                                <div class="shareholder-overview-item">
                                    <div class="shareholder-overview-icon" style="background: #28a745;">
                                        <i class="ti-wallet"></i>
                                    </div>
                                    <h5>Payments</h5>
                                    <h3>{{ $totalPayments }}</h3>
                                </div>
                            </div>
                            --}}
                        </div>
                    </div>

                    {{-- Shareholder Information Tabs --}}
                    <div class="shareholder-info-card">

                        <ul class="nav nav-tabs shareholder-detail-tabs" role="tablist">

                            <li class="nav-item">
                                <a class="nav-link active"
                                   data-toggle="tab"
                                   href="#personal-information"
                                   role="tab">
                                    <i class="ti-user mr-2"></i>
                                    Personal Information
                                </a>
                            </li>

                            <li class="nav-item">
                                <a class="nav-link"
                                   data-toggle="tab"
                                   href="#address-information"
                                   role="tab">
                                    <i class="ti-map-alt mr-2"></i>
                                    Address Information
                                </a>
                            </li>

                            <li class="nav-item">
                                <a class="nav-link"
                                   data-toggle="tab"
                                   href="#flat-information"
                                   role="tab">
                                    <i class="ti-home mr-2"></i>
                                    Flats
                                </a>
                            </li>

                            <li class="nav-item">
                                <a class="nav-link"
                                   data-toggle="tab"
                                   href="#installment-information"
                                   role="tab">
                                    <i class="ti-wallet mr-2"></i>
                                    Installments
                                </a>
                            </li>

                        </ul>

                        <div class="tab-content shareholder-tab-content">

                            {{-- Tab 1: Personal Information --}}
                            <div class="tab-pane fade show active"
                                 id="personal-information"
                                 role="tabpanel">

                                <h5 class="shareholder-card-title">
                                    <i class="ti-user mr-2"></i>
                                    Personal Details
                                </h5>

                                <div class="shareholder-info-row">
                                    <div class="shareholder-info-icon">
                                        <i class="ti-user"></i>
                                    </div>
                                    <div class="shareholder-info-label">Full Name</div>
                                    <div class="shareholder-info-value">
                                        {{ $share_holder->name }}
                                    </div>
                                </div>

                                <div class="shareholder-info-row">
                                    <div class="shareholder-info-icon">
                                        <i class="ti-mobile"></i>
                                    </div>
                                    <div class="shareholder-info-label">Phone Number</div>
                                    <div class="shareholder-info-value">
                                        {{ $share_holder->phone ?: 'N/A' }}
                                    </div>
                                </div>

                                <div class="shareholder-info-row">
                                    <div class="shareholder-info-icon">
                                        <i class="ti-email"></i>
                                    </div>
                                    <div class="shareholder-info-label">Email Address</div>
                                    <div class="shareholder-info-value">
                                        {{ $share_holder->email ?: 'N/A' }}
                                    </div>
                                </div>

                                <div class="shareholder-info-row">
                                    <div class="shareholder-info-icon">
                                        <i class="ti-id-badge"></i>
                                    </div>
                                    <div class="shareholder-info-label">NID Number</div>
                                    <div class="shareholder-info-value">
                                        {{ $share_holder->nid_number ?: 'N/A' }}
                                    </div>
                                </div>

                                <div class="shareholder-info-row">
                                    <div class="shareholder-info-icon">
                                        <i class="ti-calendar"></i>
                                    </div>
                                    <div class="shareholder-info-label">Date of Birth</div>
                                    <div class="shareholder-info-value">
                                        {{ $share_holder->date_of_birth?->format('d M, Y') ?? 'N/A' }}
                                    </div>
                                </div>

                                <div class="shareholder-info-row">
                                    <div class="shareholder-info-icon">
                                        <i class="ti-briefcase"></i>
                                    </div>
                                    <div class="shareholder-info-label">Occupation</div>
                                    <div class="shareholder-info-value">
                                        {{ $share_holder->occupation ?: 'N/A' }}
                                    </div>
                                </div>

                            </div>

                            {{-- Tab 2: Address Information --}}
                            <div class="tab-pane fade"
                                 id="address-information"
                                 role="tabpanel">

                                <h5 class="shareholder-card-title">
                                    <i class="ti-map-alt mr-2"></i>
                                    Address Details
                                </h5>

                                <div class="shareholder-info-row">
                                    <div class="shareholder-info-icon">
                                        <i class="ti-location-pin"></i>
                                    </div>
                                    <div class="shareholder-info-label">Present Address</div>
                                    <div class="shareholder-info-value">
                                        {{ $share_holder->present_address ?: 'N/A' }}
                                    </div>
                                </div>

                                <div class="shareholder-info-row">
                                    <div class="shareholder-info-icon">
                                        <i class="ti-map"></i>
                                    </div>
                                    <div class="shareholder-info-label">Permanent Address</div>
                                    <div class="shareholder-info-value">
                                        {{ $share_holder->permanent_address ?: 'N/A' }}
                                    </div>
                                </div>

                            </div>

                            {{-- Tab 3: Flats Information --}}
                            <div class="tab-pane fade"
                                 id="flat-information"
                                 role="tabpanel">

                                <h5 class="shareholder-card-title">
                                    <i class="ti-home mr-2"></i>
                                    Assigned Flats
                                </h5>

                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Flat</th>
                                                <th>Ownership</th>
                                            </tr>
                                        </thead>

                                        <tbody>
                                            @forelse($share_holder->flats as $flat)
                                                <tr>
                                                    <td>
                                                        {{ $flat->flat_name ?? $flat->flat_number ?? 'N/A' }}
                                                    </td>
                                                    <td>
                                                        {{ $flat->ownership_percentage !== null
                                                            ? number_format((float) $flat->ownership_percentage, 2) . '%'
                                                            : 'N/A' }}
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="2" class="text-center">
                                                        No flats assigned to this shareholder.
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>

                            </div>

                            {{-- Tab 4: Installment Information --}}
                            <div class="tab-pane fade"
                                 id="installment-information"
                                 role="tabpanel">

                                <h5 class="shareholder-card-title">
                                    <i class="ti-wallet mr-2"></i>
                                    Installment Schedule
                                </h5>

                                @php
                                    $installmentStatusColors = [
                                        \App\Models\InvestmentInstallment::STATUS_PAID => 'success',
                                        \App\Models\InvestmentInstallment::STATUS_PARTIAL_PAID => 'info',
                                        \App\Models\InvestmentInstallment::STATUS_PENDING => 'secondary',
                                        \App\Models\InvestmentInstallment::STATUS_OVERDUE => 'danger',
                                    ];
                                @endphp

                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Agreement</th>
                                                <th>Installment</th>
                                                <th>Due Date</th>
                                                <th>Amount</th>
                                                <th>Paid</th>
                                                <th>Remaining</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @php($hasInstallments = false)
                                            @foreach($share_holder->investmentAgreements as $agreement)
                                                @foreach($agreement->installments as $installment)
                                                    @php($hasInstallments = true)
                                                    <tr>
                                                        <td>{{ $agreement->agreement_no }}</td>
                                                        <td>#{{ $installment->installment_no }}</td>
                                                        <td>{{ $installment->due_date->format('d M, Y') }}</td>
                                                        <td>{{ number_format((float) $installment->amount, 2) }} BDT</td>
                                                        <td>{{ number_format((float) $installment->paid_amount, 2) }} BDT</td>
                                                        <td>{{ number_format(max(0, (float) $installment->amount - (float) $installment->paid_amount), 2) }} BDT</td>
                                                        <td>
                                                            <span class="badge badge-{{ $installmentStatusColors[$installment->status] ?? 'secondary' }}">
                                                                {{ $installment->status }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            @endforeach
                                            @unless($hasInstallments)
                                                <tr>
                                                    <td colspan="7" class="text-center">
                                                        No installments scheduled for this shareholder.
                                                    </td>
                                                </tr>
                                            @endunless
                                        </tbody>
                                    </table>
                                </div>

                            </div>

                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>

@include('layouts.partials.footer')
