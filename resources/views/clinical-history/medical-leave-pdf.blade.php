<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Descanso médico {{ sprintf('DM-%06d', $leave->id) }}</title>
    <style>
        @page { margin: 28pt 30pt; }
        body { font: 12px DejaVu Sans, sans-serif; color: #172641; line-height: 1.25; }
        table { width: 100%; border-collapse: collapse; }
        .first-half { min-height: 392pt; }
        .second-half { border-top: 0.7pt dashed #8396aa; padding-top: 12pt; }
        .header { border-bottom: 2.67px solid #1d315c; margin-bottom: 10.67px; }
        .header td { vertical-align: middle; padding: 0 0 8px; }
        .side { width: 124px; }
        .logo { max-width: 122.67px; max-height: 49.33px; }
        .heading { text-align: center; }
        h1 { font-size: 20px; color: #1d315c; margin: 0 0 2.67px; }
        .meta { font-size: 10.67px; text-align: right; }
        .details { table-layout: fixed; }
        .details th, .details td { padding: 5.33px 8px; border: 0.93px solid #aebfcf; vertical-align: top; overflow-wrap: break-word; }
        .details th { width: 16%; background: #eef4fa; text-align: left; color: #1d315c; }
        .issue-date { margin: 10.67px 0 0; text-align: right; }
        .signatures { page-break-inside: avoid; margin-top: 10.67px; }
        .signatures td { width: 50%; vertical-align: bottom; text-align: center; }
        .signature { display: block; width: 206.67px; margin: 0 auto; padding-top: 4px; border-top: 0.93px solid #435d75; }
        .stamp { display: block; max-width: 184px; max-height: 66.67px; margin: 0 auto 4px; }
        .stamp-space { height: 53.33px; }
    </style>
</head>
<body>
@foreach (['Copia del trabajador', 'Copia de archivo'] as $copy)
    <div class="{{ $loop->first ? 'first-half' : 'second-half' }}">
        <table class="header">
            <tr>
                <td class="side">@if ($logo)<img class="logo" src="{{ $logo }}" alt="Logo de la empresa">@endif</td>
                <td class="heading">
                    <h1>DESCANSO MÉDICO</h1>
                    {{ $site->company->trade_name ?: $site->company->legal_name }} · {{ $site->name }}
                </td>
                <td class="side meta"><strong>{{ sprintf('DM-%06d', $leave->id) }}</strong><br>{{ $copy }}</td>
            </tr>
        </table>
        <table class="details">
            <tr><th scope="row">Trabajador</th><td colspan="3">{{ $order->last_names }}, {{ $order->first_names }}</td></tr>
            <tr>
                <th scope="row">Documento</th><td>{{ $order->document_number }}</td>
                <th scope="row">Vínculo</th><td>{{ $order->affiliation === 'kolpa' ? 'KOLPA' : 'Contrata · '.($order->contractor ?? '—') }}</td>
            </tr>
            <tr><th scope="row">Área</th><td>{{ $order->work_area ?: '—' }}</td><th scope="row">Cargo</th><td>{{ $order->job_title ?: '—' }}</td></tr>
            <tr><th scope="row">Desde</th><td>{{ $start->format('d/m/Y') }}</td><th scope="row">Hasta</th><td>{{ $end->format('d/m/Y') }}</td></tr>
            <tr><th scope="row">Descanso</th><td colspan="3">{{ $days }} {{ $days === 1 ? 'día calendario' : 'días calendario' }}</td></tr>
            <tr><th scope="row">Diagnóstico médico</th><td colspan="3">{{ \Illuminate\Support\Str::squish($leave->diagnosis) }}</td></tr>
        </table>
        <p class="issue-date">{{ $site->name }} · {{ $issued->format('d/m/Y') }}</p>
        <table class="signatures">
            <tr>
                <td><span class="signature">Firma del trabajador</span></td>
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
    </div>
@endforeach
</body>
</html>
