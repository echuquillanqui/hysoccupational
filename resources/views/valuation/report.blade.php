<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 27pt 30pt; }
        body { font: 8.5pt DejaVu Sans, sans-serif; color: #172641; }
        h1 { font-size: 17pt; margin: 0 0 6pt; color: #1d315c; }
        h2 { font-size: 11pt; color: #1d315c; margin: 12pt 0 5pt; page-break-after: avoid; }
        p { margin: 2pt 0; }
        table { width: 100%; border-collapse: collapse; }
        thead { background: #1d315c; color: #fff; display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 0.7pt solid #d8e7f0; padding: 4pt 5pt; text-align: left; overflow-wrap: break-word; }
        .totals { width: 55%; page-break-inside: avoid; }
        .total { background: #eef4fa; font-weight: bold; }
        .number { text-align: right; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    @foreach ($scope as [$label, $value])
        <p><strong>{{ $label }}</strong> · {{ $value }}</p>
    @endforeach
    <h2>Totales</h2>
    @if ($medicationSummary !== null)
        <h2>Resumen por contrata</h2>
        <table>
            <thead><tr><th>Empresa</th><th>Unidades netas</th><th>Importe sin IGV (S/)</th><th>Movimientos sin costo</th></tr></thead>
            <tbody>@foreach($contractorSummary as [$company, $units, $amount, $missing])
                <tr @class(['total' => $loop->last])><th>{{ $company }}</th><td class="number">{{ $units }}</td>
                    <td class="number">{{ number_format($amount, 2) }}</td><td class="number">{{ $missing }}</td></tr>
            @endforeach</tbody>
        </table>
        <h2>Resumen por medicamento</h2>
        <table>
            <thead><tr>@foreach ($medicationSummaryHeaders as $header)<th scope="col">{{ $header }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach ($medicationSummary as [$medication, $initial, $quantity, $total])
                    <tr @class(['total' => $loop->last])>
                        <th scope="row">{{ $medication }}</th>
                        <td class="number">{{ $initial === null ? '—' : number_format($initial, 2) }}</td>
                        <td class="number">{{ $quantity }}</td>
                        <td class="number">{{ $total === null ? '—' : number_format($total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p>{{ $medicationSummaryNote }}</p>
    @else
    <table class="totals">
        <tbody>
            @foreach ($attentionTotals as [$label, $value])
                <tr @class(['total' => $loop->last])>
                    <th scope="row">{{ $label }}</th>
                    <td class="number">{{ $value }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    @endif
    <h2>Detalle</h2>
    <table>
        <thead><tr>@foreach ($headers as $header)<th scope="col">{{ $header }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $column => $value)
                        <td @class(['number' => in_array($column, $moneyColumns, true)])>
                            {{ $value === null ? '—' : (in_array($column, $moneyColumns, true) ? number_format($value, 2) : $value) }}
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($headers) }}">No hay registros para los filtros seleccionados.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
