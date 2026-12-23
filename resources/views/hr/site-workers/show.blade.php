@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>{{ $worker->name }} <small class="text-muted">{{ $worker->worker_code }}</small></h4>
        <div>
            <div class="dropdown d-inline-block">
                <button class="btn btn-light btn-sm" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Actions for site worker {{ $worker->worker_code }}">
                    <i class="ti-more-alt"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-right">
                    @can('site-workers-edit')
                        <a class="dropdown-item" href="{{ route('site-workers.edit', $worker) }}"><i class="ti-pencil mr-2"></i>Edit</a>
                    @endcan
                    @can('site-workers-delete')
                        <form method="POST" action="{{ route('site-workers.destroy', $worker) }}" onsubmit="return confirm('Delete this site worker?')">
                            @csrf
                            @method('DELETE')
                            <button class="dropdown-item text-danger" type="submit"><i class="ti-trash mr-2"></i>Delete</button>
                        </form>
                    @endcan
                </div>
            </div>
            <a class="btn btn-light" href="{{ route('site-workers.index') }}">Back</a>
        </div>
    </div>
    <div class="card"><div class="card-body">
        <h5>Worker Information</h5>
        <div class="row">
            <div class="col-md-4"><strong>Name</strong><br>{{ $worker->name }}</div>
            <div class="col-md-4"><strong>Contractor</strong><br>{{ $worker->contractor_name ?: '—' }}</div>
            <div class="col-md-4"><strong>Phone</strong><br>{{ $worker->phone }}</div>
            <div class="col-md-4 mt-3"><strong>NID</strong><br>{{ $worker->nid_number ?: '—' }}</div>
            <div class="col-md-4 mt-3"><strong>Joining date</strong><br>{{ $worker->joining_date?->format('Y-m-d') ?? '—' }}</div>
            <div class="col-md-4 mt-3"><strong>Status</strong><br>{{ ucfirst($worker->status) }}</div>
        </div>
    </div></div>
@include('layouts.partials.footer')
