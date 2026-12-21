@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="card mb-4"><div class="card-body">
        <h4 class="card-title">Employee and Contractor Assignments</h4>
        <form method="POST" action="{{ route('employee-assignments.store') }}" class="row" id="assignment-form">
            @csrf
            <div class="form-group col-md-2"><label>Person type</label><select class="form-control" name="person_type" id="person-type"><option value="employee">Employee</option><option value="worker">Site worker</option></select></div>
            <div class="form-group col-md-3" id="employee-selector"><label>Employee</label><select class="form-control" name="person_id" required>@foreach($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->employee_code }} — {{ $employee->first_name }} {{ $employee->last_name }}</option>@endforeach</select></div>
            <div class="form-group col-md-3 d-none" id="worker-selector"><label>Site worker</label><select class="form-control" name="person_id" disabled>@foreach($workers as $worker)<option value="{{ $worker->id }}">{{ $worker->worker_code }} — {{ $worker->name }}</option>@endforeach</select></div>
            <div class="form-group col-md-2"><label>Destination</label><select class="form-control" name="portfolio_type" id="portfolio-type"><option value="project">Construction project</option><option value="site">Property site</option></select></div>
            <div class="form-group col-md-3" id="project-selector"><label>Project</label><select class="form-control" name="portfolio_id" required>@foreach($projects as $project)<option value="{{ $project->id }}">{{ $project->project_code }} — {{ $project->project_name }}</option>@endforeach</select></div>
            <div class="form-group col-md-3 d-none" id="site-selector"><label>Site</label><select class="form-control" name="portfolio_id" disabled>@foreach($sites as $site)<option value="{{ $site->id }}">{{ $site->project_code }} — {{ $site->project_name }}</option>@endforeach</select></div>
            <div class="form-group col-md-2"><label>Assignment role</label><input class="form-control" name="assignment_role"></div>
            <div class="form-group col-md-2"><label>Starts</label><input class="form-control" type="date" name="starts_on" required></div>
            <div class="form-group col-md-2"><label>Ends (optional)</label><input class="form-control" type="date" name="ends_on"></div>
            <div class="form-group col-md-2 d-flex align-items-end"><button class="btn btn-primary">Assign</button></div>
        </form>
    </div></div>
    <div class="card mb-4"><div class="card-body"><h5>Employee Assignments</h5><div class="table-responsive"><table class="table table-striped"><thead><tr><th>Employee</th><th>Project / Site</th><th>Role</th><th>Period</th><th>End assignment</th></tr></thead><tbody>
        @forelse($employeeAssignments as $assignment)
            <tr><td>{{ $assignment->employee->employee_code }} — {{ $assignment->employee->first_name }} {{ $assignment->employee->last_name }}</td><td>{{ $assignment->project?->project_name ?? $assignment->site?->project_name }}</td><td>{{ $assignment->assignment_role }}</td><td>{{ $assignment->starts_on->format('Y-m-d') }} – {{ $assignment->ends_on?->format('Y-m-d') ?? 'Current' }}</td><td>@if(!$assignment->ends_on)<form method="POST" action="{{ route('employee-assignments.end', ['personType' => 'employee', 'assignment' => $assignment->id]) }}" class="form-inline">@csrf @method('PUT')<input class="form-control mr-1" type="date" name="ends_on" required><button class="btn btn-sm btn-warning">End</button></form>@endif</td></tr>
        @empty
            <tr><td colspan="5" class="text-center">No employee assignments.</td></tr>
        @endforelse
    </tbody></table></div>{{ $employeeAssignments->links() }}</div></div>
    <div class="card"><div class="card-body"><h5>Contractor Worker Assignments</h5><div class="table-responsive"><table class="table table-striped"><thead><tr><th>Worker</th><th>Project / Site</th><th>Role</th><th>Period</th><th>End assignment</th></tr></thead><tbody>
        @forelse($workerAssignments as $assignment)
            <tr><td>{{ $assignment->worker->worker_code }} — {{ $assignment->worker->name }}</td><td>{{ $assignment->project?->project_name ?? $assignment->site?->project_name }}</td><td>{{ $assignment->assignment_role }}</td><td>{{ $assignment->starts_on->format('Y-m-d') }} – {{ $assignment->ends_on?->format('Y-m-d') ?? 'Current' }}</td><td>@if(!$assignment->ends_on)<form method="POST" action="{{ route('employee-assignments.end', ['personType' => 'worker', 'assignment' => $assignment->id]) }}" class="form-inline">@csrf @method('PUT')<input class="form-control mr-1" type="date" name="ends_on" required><button class="btn btn-sm btn-warning">End</button></form>@endif</td></tr>
        @empty
            <tr><td colspan="5" class="text-center">No worker assignments.</td></tr>
        @endforelse
    </tbody></table></div>{{ $workerAssignments->links() }}</div></div>
</div>
<script>
    (function () {
        var personType = document.getElementById('person-type');
        var portfolioType = document.getElementById('portfolio-type');
        function toggleSelectors() {
            var employee = personType.value === 'employee';
            document.querySelector('#employee-selector').classList.toggle('d-none', !employee);
            document.querySelector('#worker-selector').classList.toggle('d-none', employee);
            document.querySelector('#employee-selector select').disabled = !employee;
            document.querySelector('#worker-selector select').disabled = employee;
            var project = portfolioType.value === 'project';
            document.querySelector('#project-selector').classList.toggle('d-none', !project);
            document.querySelector('#site-selector').classList.toggle('d-none', project);
            document.querySelector('#project-selector select').disabled = !project;
            document.querySelector('#site-selector select').disabled = project;
        }
        personType.addEventListener('change', toggleSelectors);
        portfolioType.addEventListener('change', toggleSelectors);
        toggleSelectors();
    })();
</script>
@include('layouts.partials.footer')
