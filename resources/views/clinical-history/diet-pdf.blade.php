<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Solicitud de dieta {{ sprintf('SD-%06d', $diet->id) }}</title>
    <style>
        @page { margin: 32pt; }
        body { font: 9pt DejaVu Sans, sans-serif; line-height: 1.3; color: #172641; }
        table { width: 100%; border-collapse: collapse; }
        .header { border-bottom: 2pt solid #1d315c; margin-bottom: 10pt; }
        .header td { padding: 0 0 8pt; vertical-align: middle; }
        .side { width: 92pt; }
        .logo { max-width: 90pt; max-height: 40pt; }
        .heading, .signatures { text-align: center; }
        h1 { color: #1d315c; font-size: 16pt; margin: 0 0 3pt; }
        h2 { color: #1d315c; font-size: 10pt; margin: 12pt 0 4pt; page-break-after: avoid; }
        .details { table-layout: fixed; }
        .details th, .details td, .notes { padding: 5pt 7pt; border: 0.7pt solid #aebfcf; overflow-wrap: break-word; }
        .details th { width: 17%; background: #eef4fa; text-align: left; }
        .signatures { margin-top: 24pt; page-break-inside: avoid; }
        .signatures td { width: 50%; vertical-align: bottom; }
        .signature { display: block; width: 162pt; margin: 0 auto; padding-top: 4pt; border-top: 0.7pt solid #435d75; }
        .stamp { display: block; max-width: 140pt; max-height: 62pt; margin: 0 auto 4pt; }
        .stamp-space { height: 46pt; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td class="side">@if ($logo)<img class="logo" src="{{ $logo }}" alt="Logo de la empresa">@endif</td>
            <td class="heading">
                <h1>SOLICITUD DE DIETA</h1>
                {{ $site->company->trade_name ?: $site->company->legal_name }} · {{ $site->name }}
            </td>
            <td class="side" style="text-align: right"><strong>{{ sprintf('SD-%06d', $diet->id) }}</strong></td>
        </tr>
    </table>
    <table class="details">
        <tr><th scope="row">Paciente</th><td colspan="3">{{ $order->last_names }}, {{ $order->first_names }}</td></tr>
        <tr>
            <th scope="row">{{ \App\Models\Patient::DOCUMENT_TYPES[$patient->document_type] }}</th><td>{{ $order->document_number }}</td>
            <th scope="row">Edad</th><td>{{ $age }} años</td>
        </tr>
        <tr>
            <th scope="row">Vínculo</th><td>{{ $order->affiliation === 'kolpa' ? 'KOLPA' : 'Contrata · '.($order->contractor ?? '—') }}</td>
            <th scope="row">Área</th><td>{{ $order->work_area ?: '—' }}</td>
        </tr>
        <tr><th scope="row">Fecha de emisión</th><td colspan="3">{{ $issued->format('d/m/Y') }}</td></tr>
    </table>
    @if (filled($diet->diagnosis))
        <h2>Diagnóstico</h2>
        <div class="notes">
            @foreach (preg_split('/\R/', $diet->diagnosis, -1, PREG_SPLIT_NO_EMPTY) as $diagnosis)
                <div>{{ $diagnosis }}</div>
            @endforeach
        </div>
    @endif
    <h2>Dieta solicitada</h2>
    <table class="details">
        @if (filled($diet->diet_type))
            <tr><th scope="row">Opción de dieta</th><td colspan="3">{{ $diet->diet_type }}</td></tr>
        @endif
        <tr>
            <th scope="row">Inicio</th><td>{{ \Illuminate\Support\Carbon::parse($diet->starts_on)->format('d/m/Y') }}</td>
            <th scope="row">Término</th><td>{{ \Illuminate\Support\Carbon::parse($diet->ends_on)->format('d/m/Y') }}</td>
        </tr>
        @if ($diet->instructions)
            <tr><th scope="row">Tipo de dieta</th><td colspan="3">{{ \Illuminate\Support\Str::squish($diet->instructions) }}</td></tr>
        @endif
    </table>
    <table class="signatures">
        <tr>
            <td><span class="signature">Firma y documento del usuario</span></td>
            <td>
                @if ($stamp)
                    <img class="stamp" src="{{ $stamp }}" alt="Sello médico">
                @else
                    <div class="stamp-space"></div>
                @endif
                <span class="signature">Sello y firma del médico</span>
            </td>
        </tr>
    </table>
</body>
</html>
