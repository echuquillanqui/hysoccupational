<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Receta médica {{ sprintf('RM-%06d', $recipe->id) }}</title>
    <style>
        @page { margin: 28pt 30pt; }
        body { font: 11px DejaVu Sans, sans-serif; color: #172641; line-height: 1.25; }
        table { width: 100%; border-collapse: collapse; }
        .header { border-bottom: 2px solid #1d315c; margin-bottom: 6px; }
        .header td { padding: 5px 0 9px; vertical-align: middle; }
        .header-side { width: 122px; }
        .logo { max-width: 120px; max-height: 52px; }
        .heading { text-align: center; }
        h1 { color: #1d315c; font-size: 20px; margin: 0 0 3px; }
        h2 { color: #1d315c; font-size: 12px; margin: 9px 0 4px; page-break-after: avoid; }
        .identity th, .identity td, .items th, .items td { border: 1px solid #aebfcf; padding: 4px 6px; }
        .identity th { width: 16%; background: #eef4fa; text-align: left; }
        .items { table-layout: fixed; }
        .items thead { display: table-header-group; }
        .items th { color: #fff; background: #1d315c; font-size: 9px; text-transform: uppercase; }
        .items td { vertical-align: top; overflow-wrap: break-word; }
        .number { text-align: center; }
        .notes { white-space: pre-wrap; overflow-wrap: break-word; }
        .instructions { border: 1px solid #aebfcf; padding: 6px; }
        .stamp { width: 200px; margin: 16px auto 0; text-align: center; page-break-inside: avoid; }
        .stamp img { display: block; margin: 0 auto 4px; max-width: 187px; max-height: 84px; }
        .stamp span { display: block; padding-top: 4px; border-top: 1px solid #435d75; }
        .first-half { min-height: 392pt; }
        .second-half { border-top: 0.7pt dashed #8396aa; padding-top: 12pt; }
    </style>
</head>
<body>
@for ($copy = 1; $copy <= 2; $copy++)
    <div class="{{ $copy === 1 ? 'first-half' : 'second-half' }}">
    <table class="header">
        <tr>
            <td class="header-side">@if ($logo)<img class="logo" src="{{ $logo }}" alt="Logo de la empresa">@endif</td>
            <td class="heading">
                <h1>RECETA MÉDICA</h1>
                {{ $site->company->trade_name ?: $site->company->legal_name }} · {{ $site->name }}
            </td>
            <td class="header-side" style="text-align: right">
                <strong>{{ sprintf('RM-%06d', $recipe->id) }}</strong><br>
                {{ $copy === 1 ? 'Copia del paciente' : 'Copia de archivo' }}
            </td>
        </tr>
    </table>
    <table class="identity">
        <tr>
            <th scope="row">Paciente</th><td>{{ $order->last_names }}, {{ $order->first_names }}</td>
            <th scope="row">Fecha</th><td>{{ \Illuminate\Support\Carbon::parse($recipe->created_at)->setTimezone('America/Lima')->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <th scope="row">{{ \App\Models\Patient::DOCUMENT_TYPES[$patient->document_type] }}</th><td>{{ $order->document_number }}</td>
            <th scope="row">N.° de HCL</th><td>{{ $order->document_number }}</td>
        </tr>
        <tr><th scope="row">Diagnóstico</th><td colspan="3" class="notes">{{ $recipe->diagnosis ?: '—' }}</td></tr>
    </table>

    <h2>Rp.</h2>
    <table class="items">
        <thead>
            <tr>
                <th scope="col" style="width: 6%">N.°</th>
                <th scope="col" style="width: 34%">Descripción</th>
                <th scope="col" style="width: 33%">Dosis y frecuencia</th>
                <th scope="col" style="width: 12%">Prescrita</th>
                <th scope="col" style="width: 15%">Cant. entregada</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
                <tr>
                    <td class="number">{{ $loop->iteration }}</td>
                    <td>{{ $item->description }} · {{ $item->presentation }}</td>
                    <td class="notes">{{ $item->posology }}</td>
                    <td class="number">{{ $item->quantity }}</td>
                    <td class="number">{{ $item->delivered_quantity ?: '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <h2>Indicaciones</h2>
    <div class="instructions notes">{{ $recipe->instructions ?: '—' }}</div>
    <div class="stamp">
        @if ($stamp)<img src="{{ $stamp }}" alt="Sello médico">@endif
        <span>Sello y firma del médico</span>
    </div>
    </div>
@endfor
</body>
</html>
