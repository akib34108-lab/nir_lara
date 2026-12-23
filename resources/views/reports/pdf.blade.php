<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #222; }
        h2 { margin: 0 0 8px; }
        .filters { margin-bottom: 12px; color: #555; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #bbb; padding: 5px; text-align: left; }
        th { background: #4b49ac; color: #fff; }
        tr:nth-child(even) td { background: #f6f6f6; }
    </style>
</head>
<body>
    <h2>{{ $title }}</h2>
    <div class="filters">
        Date From: {{ $filters['from'] ?: 'All' }} &nbsp; Date To: {{ $filters['to'] ?: 'All' }} &nbsp; Project: {{ $filters['project'] ?: 'All' }}
    </div>
    <table>
        <thead><tr>@foreach($columns as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse($rows as $row)
                <tr>@foreach(array_keys($columns) as $key)<td>{{ $row[$key] ?? '' }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($columns) }}">No records found.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
