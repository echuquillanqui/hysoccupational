<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Historia clínica {{ sprintf('OA-%06d', $order->id) }}</title>
    <style>
        @page { margin: 26pt 30pt 48pt; }
        body { font: 8pt DejaVu Sans, sans-serif; color: #172641; line-height: 1.25; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; }
        .header { background: #1d315c; color: #fff; border-bottom: 4pt solid #27b2dc; }
        .header td { vertical-align: middle; padding: 8pt 10pt; }
        .header .logo { text-align: center; width: 105pt; background: #fff; }
        .logo img { max-width: 95pt; max-height: 38pt; }
        .order-meta { text-align: right; width: 106pt; }
        h1 { font-size: 17pt; margin: 0 0 3pt; }
        p { margin: 0 0 4pt; overflow-wrap: break-word; }
        .header p { margin-bottom: 0; }
        .identity { background: #eef7fc; margin: 8pt 0; }
        .identity { table-layout: fixed; }
        .identity td { padding: 4pt 7pt; border: 1pt solid #d8e7f0; overflow-wrap: break-word; }
        .field { font-size: 7pt; font-weight: bold; color: #435d75; display: block; }
        .patient { font-size: 10pt; font-weight: bold; }
        .section-title { margin: 6pt 0 3pt; padding-bottom: 2pt; border-bottom: 1pt solid #b7d8ea;
            color: #1d315c; font-size: 9pt; page-break-after: avoid; }
        .next-entry { margin-top: 10pt; padding-top: 6pt; border-top: 1pt solid #435d75; }
        .notes { white-space: pre-wrap; }
        .vitals { table-layout: fixed; page-break-inside: avoid; }
        .vitals td { width: 25%; padding: 4pt 7pt; border: 1pt solid #d8e7f0; background: #f5fafd; }
        .vital-value { font-weight: bold; }
        .diagnoses { table-layout: fixed; }
        .diagnoses thead { display: table-header-group; }
        .diagnoses th { background: #e8f4fa; color: #1d315c; text-align: left; font-size: 8pt; }
        .diagnoses th, .diagnoses td { padding: 4pt 7pt; border: 1pt solid #d8e7f0; overflow-wrap: break-word; }
        .diagnoses td:first-child { border-left: 3pt solid #27b2dc; }
        .medical-stamp { margin: 9pt auto 3pt; width: 155pt; text-align: center; color: #435d75; page-break-inside: avoid; }
        .medical-stamp img { display: block; margin: 0 auto 4pt; max-width: 145pt; max-height: 63pt; }
        .medical-stamp span { display: block; border-top: 1pt solid #435d75; padding-top: 3pt; }
        .footer { position: fixed; bottom: -23pt; left: 0; right: 0; border-top: 1pt solid #d8e7f0; padding-top: 4pt; color: #53677a; font-size: 8pt; }
    </style>
</head>
<body>
    @php
        $admitted = \Illuminate\Support\Carbon::parse($order->created_at)->setTimezone('America/Lima');
        $age = (int) $patient->birth_date->diffInYears($admitted->toDateString());
    @endphp
    <table class="header" aria-label="Encabezado institucional">
        <tr>
            @if ($logo)
                <td class="logo"><img src="{{ $logo }}" alt="Logo de la empresa"></td>
            @endif
            <td>
                <h1>Historia clínica</h1>
                <p>{{ $site->company->trade_name ?: $site->company->legal_name }} · {{ $site->name }}</p>
            </td>
            <td class="order-meta">
                <strong>{{ sprintf('OA-%06d', $order->id) }}</strong><br>
                {{ $admitted->format('d/m/Y') }} · {{ $admitted->format('H:i') }}
            </td>
        </tr>
    </table>
    <table class="identity" aria-label="Datos del paciente">
        <colgroup>
            <col style="width: 13%">
            <col style="width: 27%">
            <col style="width: 30%">
            <col style="width: 30%">
        </colgroup>
        <tr>
            <td colspan="3"><span class="field">PACIENTE</span><span class="patient">{{ $order->last_names }}, {{ $order->first_names }}</span></td>
            <td><span class="field">N.° DE HCL</span>{{ $order->document_number }}</td>
        </tr>
        <tr>
            <td><span class="field">EDAD</span>{{ $age }} años</td>
            <td><span class="field">SEXO</span>{{ \App\Models\Patient::SEX_OPTIONS[$patient->sex] }}</td>
            <td colspan="2"><span class="field">TIPO DE ATENCIÓN</span>{{ \App\Http\Controllers\AttentionOrderController::CARE_TYPES[$order->care_type] ?? strtoupper($order->care_type ?: 'No especificado') }}</td>
        </tr>
        <tr>
            <td><span class="field">CELULAR</span>{{ $patient->phone ?: '—' }}</td>
            <td><span class="field">VÍNCULO LABORAL</span>{{ $order->affiliation === 'kolpa' ? 'KOLPA' : 'Contrata · '.($order->contractor ?? '—') }}</td>
            <td><span class="field">ÁREA</span>{{ $order->work_area ?: '—' }}</td>
            <td><span class="field">PUESTO</span>{{ $order->job_title ?: '—' }}</td>
        </tr>
    </table>
    <footer class="footer">Historia clínica · {{ sprintf('OA-%06d', $order->id) }} · Documento de uso clínico</footer>
    @foreach ($entries as $entry)
        <h2 @class(['section-title', 'next-entry' => !$loop->first])>Antecedentes y alergias</h2>
        <p class="notes"><strong>Antecedentes</strong> {{ $entry->medical_history ?: '—' }}</p>
        <p class="notes"><strong>Alergias</strong> {{ \App\Models\Patient::ALLERGY_OPTIONS[$entry->allergy_status] ?? '—' }}@if ($entry->allergies) · {{ $entry->allergies }}@endif</p>
        <h2 class="section-title">Anamnesis y examen físico</h2>
        <p><strong>TE</strong> {{ $entry->illness_duration ?: '—' }} &nbsp; <strong>FI</strong> {{ $entry->onset ?: '—' }}</p>
        <p class="notes"><strong>Signos y síntomas</strong> {{ $entry->symptoms ?: '—' }}</p>
        <p class="notes"><strong>Hallazgos del examen</strong> {{ $entry->physical_exam ?: '—' }}</p>
        @php
            $pressure = $entry->systolic !== null || $entry->diastolic !== null
                ? ($entry->systolic ?? '—').'/'.($entry->diastolic ?? '—') : null;
            $bmi = $entry->bodyMassIndex();
            $vitals = [
                'PA (mmHg)' => $pressure, 'FC (lpm)' => $entry->heart_rate, 'T° (°C)' => $entry->temperature, 'FR (rpm)' => $entry->respiratory_rate,
                'SpO2 (%)' => $entry->oxygen_saturation, 'Peso (kg)' => $entry->weight, 'Talla (cm)' => $entry->height,
                'IMC (kg/m²)' => $bmi === null ? null : number_format($bmi, 2, '.', ''),
            ];
        @endphp
        <h2 class="section-title">Signos vitales y medidas</h2>
        <table class="vitals">
            @foreach (array_chunk($vitals, 4, true) as $row)
                <tr>
                    @foreach ($row as $label => $value)
                        <td><span class="field">{{ $label }}</span><span class="vital-value">{{ $value ?? '—' }}</span></td>
                    @endforeach
                </tr>
            @endforeach
        </table>
        <h2 class="section-title">Diagnóstico y tratamiento</h2>
        <table class="diagnoses">
            <thead><tr><th scope="col" style="width: 45%">Diagnóstico</th><th scope="col" style="width: 55%">Tratamiento</th></tr></thead>
            <tbody>
                @foreach ($entry->diagnoses as $diagnosis)
                    <tr>
                        <td class="notes"><strong>{{ $diagnosis->code->code }}</strong> · {{ $diagnosis->clinical_description ?? $diagnosis->code->description }}</td>
                        <td class="notes">{{ $diagnosis->treatment }}</td>
                    </tr>
                @endforeach
                @if ($entry->diagnosis || $entry->treatment || $entry->diagnoses->isEmpty())
                    <tr><td class="notes">{{ $entry->diagnosis ?: '—' }}</td><td class="notes">{{ $entry->treatment ?: '—' }}</td></tr>
                @endif
            </tbody>
        </table>
        @if ($stamp = $stamps[$entry->stampPath() ?? ''] ?? null)
            <div class="medical-stamp">
                <img src="{{ $stamp }}" alt="Sello médico">
                <span>Sello y firma del médico</span>
            </div>
        @endif
    @endforeach
</body>
</html>
