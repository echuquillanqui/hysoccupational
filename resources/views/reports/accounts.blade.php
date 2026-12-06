<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Cuentas registradas</title>
    <style>
        body { font: 12px DejaVu Sans, sans-serif; color: #1d315c; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d4e0ec; padding: 8px; text-align: left; }
        thead { background: #1d315c; color: white; }
    </style>
</head>
<body>
    <h1>Cuentas registradas</h1>
    <p>Panel gerencial de Clínicas H&amp;S · {{ $dates->from ? $dates->from->format('d/m/Y').' a '.$dates->to->format('d/m/Y') : 'Últimos '.$months.' meses' }}</p>
    @if ($workSite)
        <p>Sede {{ $workSite->company->legal_name }} · {{ $workSite->name }}</p>
    @endif
    <table>
        <thead><tr><th>Mes</th><th>Cuentas registradas</th></tr></thead>
        <tbody>
            @foreach ($rows as $row)
                <tr><td>{{ $row['month'] }}</td><td>{{ $row['count'] }}</td></tr>
            @endforeach
        </tbody>
        <tfoot><tr><th>Total del período</th><td>{{ $periodTotal }}</td></tr></tfoot>
    </table>
</body>
</html>
