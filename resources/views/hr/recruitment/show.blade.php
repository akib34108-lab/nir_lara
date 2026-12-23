@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Application Details</h4>
        <a class="btn btn-light" href="{{ route('job-applications.index') }}">Back to applications</a>
    </div>
    <div class="row">
        <div class="col-xl-7">
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title">{{ $application->applicant_name }}</h5>
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Job Vacancy</dt><dd class="col-sm-8">{{ $application->vacancy?->job_title ?? $application->position_applied_for }}{{ $application->vacancy ? ' — '.$application->vacancy->department->name : ' (legacy application)' }}</dd>
                        <dt class="col-sm-4">Email</dt><dd class="col-sm-8">{{ $application->email }}</dd>
                        <dt class="col-sm-4">Phone</dt><dd class="col-sm-8">{{ $application->phone }}</dd>
                        <dt class="col-sm-4">Address</dt><dd class="col-sm-8">{{ $application->address ?: '—' }}</dd>
                        <dt class="col-sm-4">Education</dt><dd class="col-sm-8">{{ $application->educational_qualification ?: '—' }}</dd>
                        <dt class="col-sm-4">Experience</dt><dd class="col-sm-8">{{ $application->years_of_experience === null ? '—' : $application->years_of_experience.' years' }}</dd>
                        <dt class="col-sm-4">Application Date</dt><dd class="col-sm-8">{{ $application->applied_at?->format('Y-m-d H:i') ?? $application->created_at->format('Y-m-d H:i') }}</dd>
                        <dt class="col-sm-4">CV</dt><dd class="col-sm-8">@if($application->cv_storage_path)<a href="{{ route('job-applications.cv', $application) }}">Download CV</a>@else Not provided @endif</dd>
                        <dt class="col-sm-4">Cover Letter</dt><dd class="col-sm-8">{!! $application->cover_letter ? nl2br(e($application->cover_letter)) : '—' !!}</dd>
                    </dl>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title">Interview Management</h5>
                    <form method="POST" action="{{ route('job-applications.interviews.store', $application) }}" class="row mb-4">
                        @csrf
                        <div class="form-group col-md-3"><label>Date</label><input class="form-control" type="date" name="interview_date" value="{{ old('interview_date') }}" required></div>
                        <div class="form-group col-md-3"><label>Time</label><input class="form-control" type="time" name="interview_time" value="{{ old('interview_time') }}" required></div>
                        <div class="form-group col-md-3"><label>Type</label><select class="form-control" name="interview_type" required><option value="online" @selected(old('interview_type') === 'online')>Online</option><option value="offline" @selected(old('interview_type') === 'offline')>Offline</option></select></div>
                        <div class="form-group col-md-6"><label>Meeting Link (online)</label><input class="form-control" type="url" name="meeting_link" value="{{ old('meeting_link') }}" maxlength="2048"></div>
                        <div class="form-group col-md-6"><label>Interview Location (offline)</label><input class="form-control" name="interview_location" value="{{ old('interview_location') }}" maxlength="255"></div>
                        <div class="form-group col-md-8"><label>Interview Notes</label><textarea class="form-control" name="notes" rows="2">{{ old('notes') }}</textarea></div>
                        <div class="form-group col-md-2"><label>Result</label><select class="form-control" name="result"><option value="pending">Pending</option><option value="passed">Passed</option><option value="failed">Failed</option></select></div>
                        <div class="form-group col-md-2 d-flex align-items-end"><button class="btn btn-primary">Schedule</button></div>
                    </form>
                    @forelse($application->interviews as $interview)
                        <div class="border rounded p-3 mb-3">
                            <form method="POST" action="{{ route('job-applications.interviews.update', [$application, $interview]) }}" class="row">
                                @csrf @method('PUT')
                                <div class="form-group col-md-3"><label>Date</label><input class="form-control" type="date" name="interview_date" value="{{ $interview->interview_date->toDateString() }}" required></div>
                                <div class="form-group col-md-3"><label>Time</label><input class="form-control" type="time" name="interview_time" value="{{ substr($interview->interview_time, 0, 5) }}" required></div>
                                <div class="form-group col-md-3"><label>Type</label><select class="form-control" name="interview_type" required><option value="online" @selected($interview->interview_type === 'online')>Online</option><option value="offline" @selected($interview->interview_type === 'offline')>Offline</option></select></div>
                                <div class="form-group col-md-3"><label>Result</label><select class="form-control" name="result">@foreach(['pending','passed','failed'] as $result)<option value="{{ $result }}" @selected($interview->result === $result)>{{ ucfirst($result) }}</option>@endforeach</select></div>
                                <div class="form-group col-md-6"><label>Meeting Link</label><input class="form-control" type="url" name="meeting_link" value="{{ $interview->meeting_link }}" maxlength="2048"></div>
                                <div class="form-group col-md-6"><label>Interview Location</label><input class="form-control" name="interview_location" value="{{ $interview->interview_location }}" maxlength="255"></div>
                                <div class="form-group col-12"><label>Interview Notes</label><textarea class="form-control" name="notes" rows="2">{{ $interview->notes }}</textarea></div>
                                <div class="col-12">
                                    <button class="btn btn-sm btn-success">Save Interview</button>
                                    <button class="btn btn-sm btn-outline-danger" type="submit" form="delete-interview-{{ $interview->id }}" onclick="return confirm('Delete this interview?')">Delete</button>
                                </div>
                            </form>
                            <form id="delete-interview-{{ $interview->id }}" method="POST" action="{{ route('job-applications.interviews.destroy', [$application, $interview]) }}" class="d-none">@csrf @method('DELETE')</form>
                        </div>
                    @empty
                        <p class="text-muted mb-0">No interviews scheduled.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title">Application Review</h5>
                    <form method="POST" action="{{ route('job-applications.update', $application) }}">
                        @csrf @method('PUT')
                        <div class="form-group"><label for="application-status">Status</label><select class="form-control" id="application-status" name="status" required>@foreach(['applied','screening','interview','offered','hired','rejected'] as $status)<option value="{{ $status }}" @selected(old('status', $application->status) === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
                        <div class="form-group"><label for="employee-id">Linked Employee (hired applicants only)</label><select class="form-control" id="employee-id" name="employee_id"><option value="">Not linked</option>@foreach($employees as $employee)<option value="{{ $employee->id }}" @selected(old('employee_id', $application->employee_id) == $employee->id)>{{ $employee->employee_code }} — {{ $employee->first_name }} {{ $employee->last_name }}</option>@endforeach</select></div>
                        <div class="form-group"><label for="internal-notes">Internal HR Notes</label><textarea class="form-control" id="internal-notes" name="notes" rows="5">{{ old('notes', $application->notes) }}</textarea></div>
                        <button class="btn btn-primary">Save Review</button>
                    </form>
                    @if($application->employee)
                        <hr><strong>Employee:</strong> <a href="{{ route('employees.show', $application->employee) }}">{{ $application->employee->employee_code }} — {{ $application->employee->first_name }} {{ $application->employee->last_name }}</a>
                    @endif
                </div>
            </div>

            @if($application->status === 'hired' && ! $application->employee_id && $application->vacancy)
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Create Employee</h5>
                        <p class="text-muted">This creates one employee record in the vacancy's department and links it to this application.</p>
                        <form method="POST" action="{{ route('job-applications.employee.store', $application) }}" class="row">
                            @csrf
                            <div class="form-group col-md-6"><label>First Name</label><input class="form-control" name="first_name" value="{{ old('first_name', Str::before($application->applicant_name, ' ')) }}" required maxlength="100"></div>
                            <div class="form-group col-md-6"><label>Last Name</label><input class="form-control" name="last_name" value="{{ old('last_name', trim(Str::after($application->applicant_name, ' '))) }}" required maxlength="100"></div>
                            <div class="form-group col-md-6"><label>Email</label><input class="form-control" value="{{ $application->email }}" readonly></div>
                            <div class="form-group col-md-6"><label>Phone</label><input class="form-control" name="phone" value="{{ old('phone', $application->phone) }}" required maxlength="50"></div>
                            <div class="form-group col-md-6"><label>Gender</label><select class="form-control" name="gender"><option value="">Not specified</option><option value="Male" @selected(old('gender') === 'Male')>Male</option><option value="Female" @selected(old('gender') === 'Female')>Female</option></select></div>
                            <div class="form-group col-md-6"><label>Date of Birth</label><input class="form-control" type="date" name="date_of_birth" value="{{ old('date_of_birth') }}"></div>
                            <div class="form-group col-md-6"><label>NID</label><input class="form-control" name="nid_number" value="{{ old('nid_number') }}" maxlength="100"></div>
                            <div class="form-group col-md-6"><label>Joining Date</label><input class="form-control" type="date" name="joining_date" value="{{ old('joining_date', now()->toDateString()) }}" required></div>
                            <div class="form-group col-12"><label>Address</label><textarea class="form-control" name="address" rows="2">{{ old('address', $application->address) }}</textarea></div>
                            @if($application->vacancy->designation)
                                <div class="form-group col-12"><label>Designation</label><input class="form-control" value="{{ $application->vacancy->designation->name }}" readonly></div>
                            @else
                                <div class="form-group col-12"><label>Designation</label><select class="form-control" name="designation_id" required><option value="">Select designation</option>@foreach($designations->where('department_id', $application->vacancy->department_id) as $designation)<option value="{{ $designation->id }}" @selected(old('designation_id') == $designation->id)>{{ $designation->name }}</option>@endforeach</select></div>
                            @endif
                            <div class="form-group col-md-6"><label>Monthly Salary</label><input class="form-control" type="number" min="0" step="0.01" name="monthly_salary" value="{{ old('monthly_salary', 0) }}" required></div>
                            <div class="form-group col-md-6"><label>Employment Type</label><input class="form-control" value="{{ ucfirst(str_replace('-', ' ', $application->vacancy->employment_type)) }}" readonly></div>
                            <div class="col-12"><button class="btn btn-success">Create and Link Employee</button></div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@include('layouts.partials.footer')
