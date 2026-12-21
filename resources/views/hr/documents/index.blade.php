@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="card mb-4"><div class="card-body">
        <h4 class="card-title">Private Employee Documents</h4>
        <form method="POST" action="{{ route('employee-documents.store') }}" enctype="multipart/form-data" class="row">
            @csrf
            <div class="form-group col-md-3"><label>Employee</label><select class="form-control" name="employee_id" required>@foreach($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->employee_code }} — {{ $employee->first_name }} {{ $employee->last_name }}</option>@endforeach</select></div>
            <div class="form-group col-md-3"><label>Document title</label><input class="form-control" name="title" required></div>
            <div class="form-group col-md-2"><label>Type</label><input class="form-control" name="document_type" required></div>
            <div class="form-group col-md-3"><label>File (PDF, image, DOC)</label><input class="form-control" type="file" name="document" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required></div>
            <div class="form-group col-md-1 d-flex align-items-end"><button class="btn btn-primary">Upload</button></div>
        </form>
        <small class="text-muted">Files are stored privately and can only be retrieved through an authorized route.</small>
    </div></div>
    <div class="card"><div class="card-body"><div class="table-responsive"><table class="table table-striped"><thead><tr><th>Employee</th><th>Document</th><th>Type</th><th>Uploaded</th><th></th></tr></thead><tbody>
        @forelse($documents as $document)
            <tr><td>{{ $document->employee->employee_code }} — {{ $document->employee->first_name }} {{ $document->employee->last_name }}</td><td>{{ $document->title }}<br><small>{{ $document->original_name }}</small></td><td>{{ $document->document_type }}</td><td>{{ $document->created_at->format('Y-m-d') }}</td><td><a class="btn btn-sm btn-info" href="{{ route('employee-documents.download', $document) }}">Download</a><form method="POST" action="{{ route('employee-documents.destroy', $document) }}" class="d-inline" onsubmit="return confirm('Delete this document?')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">Delete</button></form></td></tr>
        @empty
            <tr><td colspan="5" class="text-center">No employee documents.</td></tr>
        @endforelse
    </tbody></table></div>{{ $documents->links() }}</div></div>
</div>
@include('layouts.partials.footer')
