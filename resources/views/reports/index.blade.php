@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    <div class="row">
        <div class="col-lg-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                        <h4 class="card-title mb-2">Reports &amp; Analytics</h4>
                        @can('reports-export')
                            <div>
                                <a class="btn btn-outline-primary btn-sm" href="{{ route('reports.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}"><i class="ti-file"></i> Excel</a>
                                <a class="btn btn-outline-danger btn-sm" href="{{ route('reports.pdf', request()->query()) }}" target="_blank"><i class="ti-file"></i> PDF</a>
                                <a class="btn btn-outline-secondary btn-sm" href="{{ route('reports.print', request()->query()) }}" target="_blank"><i class="ti-printer"></i> Print</a>
                            </div>
                        @endcan
                    </div>

                    <div class="row mb-3">
                        @foreach(['project' => 'ti-briefcase', 'hr' => 'ti-user', 'inventory' => 'ti-package', 'financial' => 'ti-wallet'] as $key => $icon)
                            @php
                                $label = $key === 'hr' ? 'HR Reports' : ucfirst($key).' Reports';
                            @endphp
                            <div class="col-md-3 mb-2">
                                <a href="{{ $key === 'inventory' ? route('material-reports.index') : route('reports.index', ['category' => $key]) }}" class="btn btn-light btn-block text-left">
                                    <i class="{{ $icon }} mr-2"></i>{{ $label }}
                                </a>
                            </div>
                        @endforeach
                    </div>

                    <form method="GET" class="form-row mb-3">
                        <input type="hidden" name="category" value="{{ $category }}">
                        @if($category !== 'inventory')
                            <div class="col-md-3 mb-2">
                                <label>Report</label>
                                <select name="type" class="form-control">
                                    @foreach($reports[$category] as $value => $label)
                                        <option value="{{ $value }}" {{ $type === $value ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="col-md-2 mb-2"><label>Date From</label><input type="date" name="date_from" value="{{ $filters['from'] }}" class="form-control"></div>
                        <div class="col-md-2 mb-2"><label>Date To</label><input type="date" name="date_to" value="{{ $filters['to'] }}" class="form-control"></div>
                        <div class="col-md-3 mb-2"><label>Project</label><select name="project" class="form-control"><option value="">All Projects</option>@foreach($projects as $project)<option value="{{ $project->id }}" {{ (string) $filters['project'] === (string) $project->id ? 'selected' : '' }}>{{ $project->project_name }}</option>@endforeach</select></div>
                        <div class="col-md-2 mb-2 d-flex align-items-end"><button class="btn btn-primary mr-2"><i class="ti-filter"></i> Apply</button><a class="btn btn-light" href="{{ route('reports.index', ['category' => $category]) }}">Reset</a></div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead><tr>@foreach($columns as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
                            <tbody>
                                @forelse($rows as $row)
                                    <tr>@foreach(array_keys($columns) as $key)<td>{{ $row[$key] ?? '' }}</td>@endforeach</tr>
                                @empty
                                    <tr><td colspan="{{ count($columns) }}" class="text-center">No records found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@include('layouts.partials.footer')
