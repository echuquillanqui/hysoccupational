<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ ucfirst($tab) }} de medicamentos</title>
    <style>
        body { font: 10px DejaVu Sans, sans-serif; color: #172641; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #dce7ef; padding: 6px; text-align: left; word-wrap: break-word; }
        thead { background: #1d315c; color: #fff; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <h1>{{ ucfirst($tab) }} de medicamentos</h1>
    <p>{{ $site->company->legal_name }} · {{ $site->name }}</p>
    <table>
        <thead><tr>@foreach ($headers as $header)<th>{{ $header }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($data as $row)
                <tr>@foreach ($row as $value)<td>{{ $value }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($headers) }}">Sin registros.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
