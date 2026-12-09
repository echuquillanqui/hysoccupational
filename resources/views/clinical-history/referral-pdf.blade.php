<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Hoja de referencia {{ sprintf('REF-%06d', $referral->id) }}</title>
    <style>
        @page { margin: 27pt 34pt 30pt; }
        body { font: 8.5pt DejaVu Sans, sans-serif; color: #172641; line-height: 1.24; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; overflow-wrap: break-word; }
        .header { border-bottom: 3pt solid #27b2dc; margin-bottom: 7pt; }
        .header td { vertical-align: middle; padding: 0 0 7pt; }
        .logo-cell { width: 105pt; } .logo { max-width: 96pt; max-height: 42pt; }
        .title { text-align: center; } h1 { margin: 0 0 2pt; font-size: 15pt; color: #1d315c; }
        .number { width: 100pt; text-align: right; }
        .identity { table-layout: fixed; background: #eef7fc; margin-bottom: 6pt; }
        .identity th, .identity td { padding: 3.5pt 5pt; border: .7pt solid #c9dce8; }
        .identity th { width: 14%; text-align: left; color: #435d75; font-size: 7pt; }
        h2 { margin: 6pt 0 2pt; padding-bottom: 1.5pt; border-bottom: .7pt solid #8ebbd1; color: #1d315c; font-size: 8.5pt; text-transform: uppercase; page-break-after: avoid; }
        .content { min-height: 25pt; white-space: pre-wrap; padding: 3pt 2pt; }
        .vitals { table-layout: fixed; background: #f5fafd; }
        .vitals td { width: 20%; padding: 4pt 5pt; border: .7pt solid #c9dce8; }
        .label { display: block; color: #435d75; font-size: 7pt; font-weight: bold; }
        .signatures { margin-top: 20pt; page-break-inside: avoid; table-layout: fixed; }
        .signatures td { width: 50%; padding: 0 15pt; text-align: center; vertical-align: bottom; }
        .stamp { display: block; max-width: 135pt; max-height: 58pt; margin: 0 auto 3pt; }
        .stamp-space { height: 47pt; }
        .signature { display: block; border-top: .7pt solid #435d75; padding-top: 3pt; font-weight: bold; }
        .signature-detail { display: block; margin-top: 2pt; color: #53677a; font-size: 7pt; }
    </style>
</head>
<body>
    <table class="header"><tr>
        <td class="logo-cell">@if($logo)<img class="logo" src="{{ $logo }}" alt="Logo">@endif</td>
        <td class="title"><h1>HOJA DE REFERENCIA</h1>{{ $site->company->trade_name ?: $site->company->legal_name }} · {{ $site->name }}</td>
        <td class="number"><strong>{{ sprintf('REF-%06d', $referral->id) }}</strong><br>{{ $issued->format('d/m/Y') }}</td>
    </tr></table>
    <table class="identity">
        <tr><th>Paciente</th><td colspan="3"><strong>{{ $order->last_names }}, {{ $order->first_names }}</strong></td></tr>
        <tr><th>N.° de HCL</th><td>{{ $order->document_number }}</td><th>Edad</th><td>{{ $age }} años</td></tr>
        <tr><th>Destino</th><td>{{ $referral->destination ?: '—' }}</td><th>Servicio</th><td>{{ $referral->specialty ?: '—' }}</td></tr>
    </table>
    <h2>Anamnesis</h2><div class="content">{{ $referral->anamnesis }}</div>
    <h2>Antecedentes</h2><div class="content">{{ $referral->medical_background ?: '—' }}</div>
    <h2>Funciones vitales</h2>
    <table class="vitals"><tr>
        <td><span class="label">PA</span>{{ $referral->blood_pressure ?: '—' }}</td>
        <td><span class="label">FC (lpm)</span>{{ $referral->heart_rate ?: '—' }}</td>
        <td><span class="label">FR (rpm)</span>{{ $referral->respiratory_rate ?: '—' }}</td>
        <td><span class="label">T° (°C)</span>{{ $referral->temperature ?: '—' }}</td>
        <td><span class="label">Sat. O₂ (%)</span>{{ $referral->oxygen_saturation ?: '—' }}</td>
    </tr></table>
    <h2>Examen físico</h2><div class="content">{{ $referral->physical_exam ?: '—' }}</div>
    <h2>Diagnósticos</h2><div class="content">{{ $referral->diagnoses }}</div>
    <h2>Tratamiento</h2><div class="content">{{ $referral->treatment ?: '—' }}</div>
    <h2>Se solicita</h2><div class="content">{{ $referral->requested_service }}</div>
    <table class="signatures"><tr>
        <td>
            @if($stamp)<img class="stamp" src="{{ $stamp }}" alt="Sello del profesional">@else<div class="stamp-space"></div>@endif
            <span class="signature">PERSONAL DE SALUD QUE REFIERE</span><span class="signature-detail">{{ $referral->referrer }}</span>
        </td>
        <td><div class="stamp-space"></div><span class="signature">MÉDICO QUE RECEPCIONA</span><span class="signature-detail">{{ $referral->receiving_doctor ?: 'Nombre, firma y sello' }}</span></td>
    </tr></table>
</body>
</html>
