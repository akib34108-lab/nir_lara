@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    @php($editing = isset($vacancy))
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="card-title mb-0">{{ $editing ? 'Edit Job Vacancy' : 'Create Job Vacancy' }}</h4>
                <a class="btn btn-light" href="{{ route('job-vacancies.index') }}">Back to vacancies</a>
            </div>
            <ul class="nav nav-tabs mb-3">
                <li class="nav-item"><a class="nav-link" href="{{ route('job-applications.index') }}">Applications</a></li>
                <li class="nav-item"><a class="nav-link active" href="{{ route('job-vacancies.index') }}">Job Vacancies</a></li>
            </ul>
            <form method="POST" action="{{ $editing ? route('job-vacancies.update', $vacancy) : route('job-vacancies.store') }}" class="row">
                @csrf
                @if($editing) @method('PUT') @endif
                <div class="form-group col-md-6"><label for="job-title">Job Title / Position</label><input id="job-title" class="form-control" name="job_title" value="{{ old('job_title', $vacancy->job_title ?? '') }}" maxlength="255" required></div>
                <div class="form-group col-md-3"><label for="department-id">Department</label><select id="department-id" class="form-control" name="department_id" required><option value="">Select department</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected(old('department_id', $vacancy->department_id ?? '') == $department->id)>{{ $department->name }}</option>@endforeach</select></div>
                <div class="form-group col-md-3"><label for="designation-id">Existing Designation (optional)</label><select id="designation-id" class="form-control" name="designation_id"><option value="">Custom title</option>@foreach($designations as $designation)<option value="{{ $designation->id }}" @selected(old('designation_id', $vacancy->designation_id ?? '') == $designation->id)>{{ $designation->name }} — {{ $designation->department->name }}</option>@endforeach</select></div>
                <div class="form-group col-md-3"><label for="vacancy-count">Number of Vacancies</label><input id="vacancy-count" class="form-control" type="number" min="1" max="65535" name="number_of_vacancies" value="{{ old('number_of_vacancies', $vacancy->number_of_vacancies ?? 1) }}" required></div>
                <div class="form-group col-md-3"><label for="employment-type">Employment Type</label><select id="employment-type" class="form-control" name="employment_type" required>@foreach(['full-time','part-time','contract','internship'] as $type)<option value="{{ $type }}" @selected(old('employment_type', $vacancy->employment_type ?? '') === $type)>{{ ucfirst(str_replace('-', ' ', $type)) }}</option>@endforeach</select></div>
                <div class="form-group col-md-3"><label for="job-location">Job Location</label><input id="job-location" class="form-control" name="job_location" value="{{ old('job_location', $vacancy->job_location ?? '') }}" maxlength="255" required></div>
                <div class="form-group col-md-3"><label for="deadline">Application Deadline</label><input id="deadline" class="form-control" type="date" name="application_deadline" value="{{ old('application_deadline', isset($vacancy) ? $vacancy->application_deadline->toDateString() : '') }}" required></div>
                <div class="form-group col-md-3"><label for="salary-minimum">Salary Minimum</label><input id="salary-minimum" class="form-control" type="number" min="0" step="0.01" name="salary_minimum" value="{{ old('salary_minimum', $vacancy->salary_minimum ?? '') }}" required></div>
                <div class="form-group col-md-3"><label for="salary-maximum">Salary Maximum</label><input id="salary-maximum" class="form-control" type="number" min="0" step="0.01" name="salary_maximum" value="{{ old('salary_maximum', $vacancy->salary_maximum ?? '') }}" required></div>
                <div class="form-group col-md-6"><label for="required-experience">Required Experience</label><input id="required-experience" class="form-control" name="required_experience" value="{{ old('required_experience', $vacancy->required_experience ?? '') }}" maxlength="100" placeholder="e.g. 3+ years" required></div>
                <div class="form-group col-md-6"><label for="education-requirements">Educational Requirements</label><textarea id="education-requirements" class="form-control" name="educational_requirements" rows="2" required>{{ old('educational_requirements', $vacancy->educational_requirements ?? '') }}</textarea></div>
                <div class="form-group col-md-6"><label for="required-skills">Required Skills</label><textarea id="required-skills" class="form-control" name="required_skills" rows="2" required>{{ old('required_skills', $vacancy->required_skills ?? '') }}</textarea></div>
                <div class="form-group col-md-12"><label for="job-description">Job Description</label><textarea id="job-description" class="form-control" name="job_description" rows="5" required>{{ old('job_description', $vacancy->job_description ?? '') }}</textarea></div>
                <div class="form-group col-md-3"><label for="vacancy-status">Vacancy Status</label><select id="vacancy-status" class="form-control" name="status" required>@foreach(['draft','published','closed'] as $status)<option value="{{ $status }}" @selected(old('status', $vacancy->status ?? 'draft') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
                <div class="col-12"><button class="btn btn-primary">{{ $editing ? 'Save Changes' : 'Create Vacancy' }}</button> <a class="btn btn-light" href="{{ route('job-vacancies.index') }}">Cancel</a></div>
            </form>
        </div>
    </div>
@include('layouts.partials.footer')
