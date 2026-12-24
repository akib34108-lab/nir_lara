@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')

<div class="content-wrapper">
    <div class="row">
        <div class="col-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h4 class="card-title mb-1">Activity Logs</h4>
                            <p class="text-muted mb-0">Recent record changes across the system.</p>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>When</th>
                                    <th>Performed By</th>
                                    <th>Action</th>
                                    <th>Record</th>
                                    <th>Details</th>
                                    <th>Changed Fields</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($activityLogs as $activityLog)
                                    <tr>
                                        <td>{{ $activityLog->created_at->format('d M Y, H:i:s') }}</td>
                                        <td>
                                            {{ $activityLog->causer_name ?: ($activityLog->causer_id ? 'User #'.$activityLog->causer_id : 'System') }}
                                        </td>
                                        <td><span class="badge badge-info">{{ \Illuminate\Support\Str::headline($activityLog->event) }}</span></td>
                                        <td>{{ \Illuminate\Support\Str::headline(class_basename($activityLog->subject_type)) }}{{ $activityLog->subject_id ? ' #'.$activityLog->subject_id : '' }}</td>
                                        <td>{{ $activityLog->summary }}</td>
                                        <td>{{ $activityLog->changed_fields ? implode(', ', $activityLog->changed_fields) : '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">
                                            No activity has been recorded yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-center mt-3">
                        {{ $activityLogs->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>

@include('layouts.partials.footer')
