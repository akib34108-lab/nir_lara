@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="card mb-4"><div class="card-body">
        <h4 class="card-title">Site Manager Assignments</h4>
        <p class="card-description">A site can have multiple active managers. Date ranges preserve the approval history.</p>
        <form method="POST" action="{{ route('site-manager-assignments.store') }}" class="row">
            @csrf
            <div class="form-group col-md-4"><label>Site</label><select class="form-control" name="site_id" required>@foreach($sites as $site)<option value="{{ $site->id }}">{{ $site->project_code }} — {{ $site->project_name }}</option>@endforeach</select></div>
            <div class="form-group col-md-4"><label>Project Manager</label><select class="form-control" name="user_id" required>@foreach($managers as $manager)<option value="{{ $manager->id }}">{{ $manager->name }}</option>@endforeach</select></div>
            <div class="form-group col-md-2"><label>Starts</label><input class="form-control" type="date" name="starts_on" required></div>
            <div class="form-group col-md-2"><label>Ends (optional)</label><input class="form-control" type="date" name="ends_on"></div>
            <div class="form-group col-12"><button class="btn btn-primary">Assign Manager</button></div>
        </form>
    </div></div>
    <div class="card"><div class="card-body"><div class="table-responsive"><table class="table table-striped"><thead><tr><th>Site</th><th>Manager</th><th>Period</th><th>Update end date</th></tr></thead><tbody>
        @forelse($assignments as $assignment)
            <tr><td>{{ $assignment->site->project_name }}</td><td>{{ $assignment->manager->name }}</td><td>{{ $assignment->starts_on->format('Y-m-d') }} – {{ $assignment->ends_on?->format('Y-m-d') ?? 'Current' }}</td><td>@if(!$assignment->ends_on)<form method="POST" action="{{ route('site-manager-assignments.update', $assignment) }}" class="form-inline">@csrf @method('PUT')<input class="form-control mr-1" type="date" name="ends_on" required><button class="btn btn-sm btn-success">End assignment</button></form>@else — @endif</td></tr>
        @empty
            <tr><td colspan="4" class="text-center">No site manager assignments.</td></tr>
        @endforelse
    </tbody></table></div>{{ $assignments->links() }}</div></div>
</div>
@include('layouts.partials.footer')
