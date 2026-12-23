<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #222; }
        h2 { margin: 0 0 10px; }
        .filters { margin-bottom: 12px; color: #555; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #bbb; padding: 6px; text-align: left; }
        th { background: #4b49ac; color: #fff; }
        .toolbar { margin: 10px 0; }
        @media print { .toolbar { display: none; } }
    </style>
</head>
<body>
    @php($printRows = isset($exportRows) ? $exportRows : $rows)
    <div class="toolbar"><button type="button" onclick="window.print()">Print Report</button></div>
    <h2>{{ $title }}</h2>
    <div class="filters">
        Date From: {{ $filters['from'] ?: 'All' }} &nbsp; Date To: {{ $filters['to'] ?: 'All' }} &nbsp; Project: {{ $filters['project'] ?: 'All' }}
    </div>
    <table>
        <thead><tr>@foreach($columns as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse($printRows as $row)
                <tr>@foreach(array_keys($columns) as $key)<td>{{ $row[$key] ?? '' }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($columns) }}">No records found.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
