<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Solicitud de medicamentos {{ $number }}</title>
    <style>
        body { font: 10px DejaVu Sans, sans-serif; color: #172641; }
        h1 { font-size: 17px; margin-bottom: 6px; }
        p { margin: 4px 0; overflow-wrap: break-word; }
        table { width: 100%; margin-top: 12px; border-collapse: collapse; table-layout: fixed; }
        th, td { padding: 6px; border: 1px solid #dce7ef; text-align: left; word-wrap: break-word; }
        thead { background: #1d315c; color: white; display: table-header-group; }
        tbody tr { page-break-inside: avoid; }
        .quantity { text-align: right; }
        .stock-alert { color: #991b1b; background: #fee2e2; font-weight: bold; }
        .stock-alert-label { display: block; font-size: 8px; }
    </style>
</head>
<body>
    <h1>Solicitud de medicamentos {{ $number }}</h1>
    <p><strong>Empresa y sede</strong> {{ $site->company->legal_name }} · {{ $site->name }}</p>
    <p><strong>Fecha de registro</strong> {{ $order->created_at }}</p>
    <p><strong>Solicitante</strong> {{ $order->responsible }}</p>
    <p><strong>Medicamentos solicitados</strong> {{ $items->count() }}</p>
    <p>El stock actual corresponde al momento de descargar el PDF.</p>
    @if ($order->notes)
        <p><strong>Observaciones</strong> {{ $order->notes }}</p>
    @endif
    <table>
        <thead>
            <tr>
                <th style="width: 5%">N.º</th><th style="width: 21%">Código</th><th style="width: 23%">Medicamento</th>
                <th style="width: 13%">Presentación</th><th class="quantity" style="width: 10%">Stock actual</th>
                <th class="quantity" style="width: 10%">Stock mínimo</th><th class="quantity" style="width: 10%">Solicitado</th><th class="quantity" style="width: 10%">Despachado</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td><td>{{ $item->code }}</td><td>{{ $item->description }}</td>
                    <td>{{ $item->presentation }}</td>
                    <td class="quantity{{ $item->stock <= $item->minimum_stock ? ' stock-alert' : '' }}">
                        {{ $item->stock }}
                        @if ($item->stock <= $item->minimum_stock)
                            <span class="stock-alert-label">Alerta</span>
                        @endif
                    </td>
                    <td class="quantity">{{ $item->minimum_stock }}</td><td class="quantity">{{ $item->quantity }}</td><td class="quantity">{{ $item->dispatched_quantity ?? '—' }}@if($item->dispatch_reason)<span class="stock-alert-label">{{ $item->dispatch_reason }}</span>@endif</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
