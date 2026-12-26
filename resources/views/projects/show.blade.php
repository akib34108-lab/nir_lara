@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    <div class="row mb-3">
        <div class="col-md-8">
            <div class="d-flex align-items-center flex-wrap">
                <h3 class="mb-1 mr-3">{{ $project->project_name }}</h3>
                <span class="badge badge-primary mr-2">
                    {{ $project->project_code }}
                </span>
            </div>
            <p class="text-muted mt-2 mb-0">
                Project Overview & Details
            </p>
        </div>
        <div class="col-md-4 d-flex justify-content-md-end align-items-center mt-3 mt-md-0">
            @can('projects-list')
                <a href="{{ route('projects.index') }}" class="btn btn-light mr-2">
                    <i class="ti-arrow-left"></i> Back to Projects
                </a>
            @endcan
            @can('projects-edit')
                <a href="{{ route('projects.edit', $project->id) }}"
                   class="btn btn-primary">
                    <i class="ti-pencil"></i> Edit Project
                </a>
            @endcan
        </div>
    </div>
    <div class="row mb-3">
        <div class="col-12">
            <nav class="nav nav-pills flex-wrap" aria-label="Project details sections">
                <a class="nav-link" href="#overview">Overview</a>
                <a class="nav-link" href="#financial">Financial</a>
                <a class="nav-link" href="#progress-history">Progress</a>
                <a class="nav-link" href="#milestones">Milestones</a>
                <a class="nav-link" href="#sites">Sites</a>
                <a class="nav-link" href="#team">Team</a>
                <a class="nav-link" href="#activities">Activities</a>
            </nav>
        </div>
    </div>
    <div class="row" id="overview">
        <div class="col-md-6 col-lg-3 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <p class="text-muted mb-2">Estimated Budget</p>
                    <h3 class="font-weight-bold">
                        ৳ {{ number_format($project->estimated_budget, 2) }}
                    </h3>
                    <p class="text-muted mb-0">
                        Total Project Budget
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <p class="text-muted mb-2">Project Progress</p>
                    <h3 class="font-weight-bold">
                        {{ $project->progress }}%
                    </h3>
                    <div class="progress mt-3" style="height: 8px;">
                        <div class="progress-bar bg-success"
                             role="progressbar"
                             style="width: {{ $project->progress }}%"
                             aria-valuenow="{{ $project->progress }}"
                             aria-valuemin="0"
                             aria-valuemax="100">
                        </div>
                    </div>
                    <p class="text-muted mt-2 mb-0">
                        Overall completion
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <p class="text-muted mb-2">Start Date</p>
                    <h4 class="font-weight-bold">
                        {{ $project->start_date
                            ? \Carbon\Carbon::parse($project->start_date)->format('d M Y')
                            : 'N/A' }}
                    </h4>
                    <p class="text-muted mb-0">
                        Project commencement
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <p class="text-muted mb-2">Expected Completion</p>
                    <h4 class="font-weight-bold">
                        {{ $project->expected_end_date
                            ? \Carbon\Carbon::parse($project->expected_end_date)->format('d M Y')
                            : 'N/A' }}
                    </h4>
                    <p class="text-muted mb-0">
                        Target completion date
                    </p>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-lg-8 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">
                        Project Information
                    </h4>
                    <p class="card-description">
                        Basic information about this project
                    </p>
                    <div class="table-responsive">
                        <table class="table table-borderless">
                            <tbody>
                                <tr>
                                    <th width="35%">Project Name</th>
                                    <td>{{ $project->project_name }}</td>
                                </tr>
                                <tr>
                                    <th>Project Code</th>
                                    <td>{{ $project->project_code }}</td>
                                </tr>
                                <tr>
                                    <th>Client</th>
                                    <td>
                                        {{ $project->client?->name ?? 'N/A' }}
                                    </td>
                                </tr>
                                <tr>
                                    <th>Project Manager</th>
                                    <td>
                                        {{ $project->projectManager?->name ?? 'Not Assigned' }}
                                        @if($project->projectManager?->email)
                                            <br><small class="text-muted">{{ $project->projectManager->email }}</small>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Client Contact</th>
                                    <td>
                                        {{ $project->client?->phone ?? 'N/A' }}
                                        @if($project->client?->email)
                                            <br><small class="text-muted">{{ $project->client->email }}</small>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>City</th>
                                    <td>{{ $project->city ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Site Address</th>
                                    <td>{{ $project->site_address ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Project Type</th>
                                    <td class="text-muted">Not recorded</td>
                                </tr>
                                <tr>
                                    <th>Estimated Budget</th>
                                    <td>
                                        ৳ {{ number_format($project->estimated_budget, 2) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">
                        Project Status
                    </h4>
                    <p class="card-description">
                        Current project condition
                    </p>
                    @php
                        $projectStatuses = [
                            '1' => ['Planning', 'info'],
                            '2' => ['Pending In Progress', 'warning'],
                            '3' => ['Active', 'primary'],
                            '4' => ['On Hold', 'secondary'],
                            '5' => ['Completed', 'success'],
                            '6' => ['Cancelled', 'danger'],
                            'planning' => ['Planning', 'info'],
                            'pending_in_progress' => ['Pending In Progress', 'warning'],
                            'in_progress' => ['In Progress', 'primary'],
                            'active' => ['Active', 'primary'],
                            'on_hold' => ['On Hold', 'secondary'],
                            'completed' => ['Completed', 'success'],
                            'cancelled' => ['Cancelled', 'danger'],
                        ];
                        $statusKey = strtolower(str_replace([' ', '-'], '_', (string) $project->status));
                        [$statusName, $statusColor] = $projectStatuses[$statusKey] ?? ['Unknown', 'dark'];
                    @endphp
                    <div class="text-center py-4">
                        <h1 class="display-4 text-primary">
                            {{ $project->progress }}%
                        </h1>
                        <p class="text-muted">
                            Project Progress
                        </p>
                        <span class="badge badge-{{ $statusColor }} p-2">
                            {{ $statusName }}
                        </span>
                    </div>
                    <div class="progress" style="height: 10px;">
                        <div class="progress-bar bg-primary"
                             style="width: {{ $project->progress }}%">
                        </div>
                    </div>
                    <div class="d-flex justify-content-between mt-2">
                        <small class="text-muted">0%</small>
                        <small class="text-muted">100%</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Please fix the following errors:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <div class="row" id="progress-history">
        <div class="col-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Progress History</h4>
                    <p class="card-description">Previous progress updates for this project.</p>
                    @forelse($project->progressHistory as $progress)
                        <div class="border-bottom pb-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center flex-wrap">
                                <strong>{{ \Carbon\Carbon::parse($progress->progress_date)->format('d M Y') }}</strong>
                                <span class="badge badge-success">{{ $progress->progress_percentage }}%</span>
                            </div>
                            <div class="progress mt-2" style="height: 8px;">
                                <div class="progress-bar bg-success" role="progressbar"
                                     style="width: {{ $progress->progress_percentage }}%;"
                                     aria-valuenow="{{ $progress->progress_percentage }}"
                                     aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <p class="mt-2 mb-1">{{ $progress->remarks ?: 'No remarks provided.' }}</p>
                            <small class="text-muted">Updated by: {{ $progress->creator->name ?? 'N/A' }}</small>
                        </div>
                    @empty
                        <p class="text-muted mb-0">No progress history available yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
    <div class="row" id="financial">
        <div class="col-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Financial Overview</h4>
                    <div class="row align-items-center">
                        <div class="col-md-4">
                            <small class="text-muted">Total Project Budget</small>
                            <h4 class="font-weight-bold mt-2">
                                ৳ {{ number_format((float) $project->estimated_budget, 2) }}
                            </h4>
                        </div>
                        <div class="col-md-8">
                            <p class="text-muted mb-0">
                                Project expenses are not recorded against this budget in the available project data.
                                Spent amount, remaining budget, and utilization are therefore not calculated.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row" id="milestones">
        <div class="col-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Project Milestones</h4>
                    <p class="card-description">Milestone progress recorded for this project.</p>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Milestone</th>
                                    <th>Start Date</th>
                                    <th>Due Date</th>
                                    <th>Status</th>
                                    <th>Progress</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($project->milestones as $milestone)
                                    @php
                                        $milestoneStatus = $milestone->status ?: 'Not recorded';
                                        $milestoneStatusColors = [
                                            'pending' => 'warning',
                                            'in_progress' => 'primary',
                                            'completed' => 'success',
                                        ];
                                        $milestoneStatusColor = $milestoneStatusColors[strtolower($milestoneStatus)] ?? 'secondary';
                                        $milestoneProgress = max(0, min(100, (float) $milestone->percentage));
                                    @endphp
                                    <tr>
                                        <td>{{ $milestone->milestone_name }}</td>
                                        <td class="text-muted">Not recorded</td>
                                        <td class="text-muted">Not recorded</td>
                                        <td>
                                            <span class="badge badge-{{ $milestoneStatusColor }}">
                                                {{ ucwords(str_replace('_', ' ', $milestoneStatus)) }}
                                            </span>
                                        </td>
                                        <td style="min-width: 150px;">
                                            <div class="d-flex align-items-center">
                                                <div class="progress flex-grow-1 mr-2" style="height: 7px;">
                                                    <div class="progress-bar bg-primary"
                                                         role="progressbar"
                                                         style="width: {{ $milestoneProgress }}%"
                                                         aria-valuenow="{{ $milestoneProgress }}"
                                                         aria-valuemin="0"
                                                         aria-valuemax="100"></div>
                                                </div>
                                                <small>{{ number_format($milestoneProgress, 0) }}%</small>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            No milestones have been recorded for this project.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <small class="text-muted">Milestone start and due dates are not stored in the current system.</small>
                </div>
            </div>
        </div>
    </div>
    <div class="row" id="sites">
        <div class="col-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Project Sites</h4>
                    <p class="card-description">Sites linked through this project's team or equipment assignments.</p>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Site Name</th>
                                    <th>Site Code</th>
                                    <th>Location</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($sites as $site)
                                    @php
                                        $siteStatuses = [
                                            1 => ['Planning', 'info'],
                                            2 => ['Active', 'primary'],
                                            3 => ['On Hold', 'warning'],
                                            4 => ['Completed', 'success'],
                                            5 => ['Cancelled', 'danger'],
                                        ];
                                        [$siteStatusName, $siteStatusColor] = $siteStatuses[$site->project_status] ?? ['Unknown', 'secondary'];
                                        $siteLocation = collect([$site->address, $site->area, $site->city, $site->district, $site->country])
                                            ->filter()
                                            ->implode(', ');
                                    @endphp
                                    <tr>
                                        <td>{{ $site->project_name }}</td>
                                        <td>{{ $site->project_code }}</td>
                                        <td>{{ $siteLocation ?: 'N/A' }}</td>
                                        <td><span class="badge badge-{{ $siteStatusColor }}">{{ $siteStatusName }}</span></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">
                                            No sites are linked to this project yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row" id="team">
        <div class="col-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Project Team</h4>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Member</th>
                                    <th>Type</th>
                                    <th>Designation / Role</th>
                                    <th>Contact</th>
                                    <th>Assigned From</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($project->employeeAssignments as $assignment)
                                    @if($assignment->employee)
                                        <tr>
                                            <td>{{ trim($assignment->employee->first_name.' '.$assignment->employee->last_name) }}</td>
                                            <td>Employee</td>
                                            <td>{{ $assignment->employee->designation?->name ?? $assignment->assignment_role ?? 'N/A' }}</td>
                                            <td>
                                                {{ $assignment->employee->phone ?: 'N/A' }}
                                                @if($assignment->employee->email)
                                                    <br><small class="text-muted">{{ $assignment->employee->email }}</small>
                                                @endif
                                            </td>
                                            <td>{{ $assignment->starts_on?->format('d M Y') ?? 'N/A' }}</td>
                                        </tr>
                                    @endif
                                @empty
                                @endforelse
                                @foreach($project->workerAssignments as $assignment)
                                    @if($assignment->worker)
                                        <tr>
                                            <td>{{ $assignment->worker->name }}</td>
                                            <td>Site Worker</td>
                                            <td>{{ $assignment->assignment_role ?? $assignment->worker->contractor_name ?? 'N/A' }}</td>
                                            <td>{{ $assignment->worker->phone ?: 'N/A' }}</td>
                                            <td>{{ $assignment->starts_on?->format('d M Y') ?? 'N/A' }}</td>
                                        </tr>
                                    @endif
                                @endforeach
                                @if($project->employeeAssignments->every(fn ($assignment) => ! $assignment->employee)
                                    && $project->workerAssignments->every(fn ($assignment) => ! $assignment->worker))
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            No team members are assigned to this project yet.
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row" id="activities">
        <div class="col-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Recent Project Activities</h4>
                    @forelse($recentActivities as $activity)
                        <div class="border-bottom pb-3 mb-3">
                            <div class="d-flex justify-content-between align-items-start flex-wrap">
                                <strong>{{ $activity->summary }}</strong>
                                <small class="text-muted">
                                    {{ $activity->created_at?->format('d M Y, h:i A') ?? 'N/A' }}
                                </small>
                            </div>
                            @if($activity->changed_fields)
                                <p class="mb-1 mt-2">
                                    Changed: {{ implode(', ', $activity->changed_fields) }}
                                </p>
                            @endif
                            <small class="text-muted">
                                By {{ $activity->causer_name ?? $activity->causer?->name ?? 'System' }}
                            </small>
                        </div>
                    @empty
                        <p class="text-muted mb-0">No project activity has been recorded yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">
                        Project Timeline
                    </h4>
                    <p class="card-description">
                        Important dates for this project
                    </p>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="border rounded p-3">
                                <small class="text-muted">Start Date</small>
                                <h5 class="mt-2">
                                    {{ $project->start_date
                                        ? \Carbon\Carbon::parse($project->start_date)->format('d M Y')
                                        : 'N/A' }}
                                </h5>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="border rounded p-3">
                                <small class="text-muted">Expected End Date</small>
                                <h5 class="mt-2">
                                    {{ $project->expected_end_date
                                        ? \Carbon\Carbon::parse($project->expected_end_date)->format('d M Y')
                                        : 'N/A' }}
                                </h5>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="border rounded p-3">
                                <small class="text-muted">Actual End Date</small>
                                <h5 class="mt-2">
                                    {{ $project->actual_end_date
                                        ? \Carbon\Carbon::parse($project->actual_end_date)->format('d M Y')
                                        : 'Not Completed' }}
                                </h5>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">
                        Project Description
                    </h4>
                    <p class="card-description">
                        Detailed description of the project
                    </p>
                    <div class="border rounded p-3">
                        @if($project->description)
                            {!! nl2br(e($project->description)) !!}
                        @else
                            <span class="text-muted">
                                No project description available.
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <small class="text-muted">
                                Created At
                            </small>
                            <p class="mb-0">
                                {{ $project->created_at
                                    ? $project->created_at->format('d M Y, h:i A')
                                    : 'N/A' }}
                            </p>
                        </div>
                        <div class="col-md-6 mt-3 mt-md-0">
                            <small class="text-muted">
                                Last Updated
                            </small>
                            <p class="mb-0">
                                {{ $project->updated_at
                                    ? $project->updated_at->format('d M Y, h:i A')
                                    : 'N/A' }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@include('layouts.partials.footer')