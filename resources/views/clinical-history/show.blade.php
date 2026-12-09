@extends('layouts.app')

@section('content')
<div class="container">
    <header class="configuration-header mb-4">
        <div class="configuration-heading">
            <a class="configuration-back" href="{{ route('clinical-history.index', $order->id) }}"><i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i> Historia clínica</a>
            <h1 class="mb-1">Evolución clínica</h1>
            @include('clinical-history.patient-context')
            <p class="mb-0 mt-1">Evolución: {{ $entry->occurred_at->copy()->setTimezone('America/Lima')->format('d/m/Y H:i') }}</p>
        </div>
    </header>
    @include('access.feedback')
    @include('clinical-history.tabs')
    @php
        $measurements = [
            'Presión arterial (mmHg)' => $entry->systolic !== null || $entry->diastolic !== null
                ? ($entry->systolic ?? '—').'/'.($entry->diastolic ?? '—') : null,
        ];
        foreach (\App\Models\ClinicalEntry::MEASUREMENTS as $field => [$label]) {
            if (in_array($field, ['systolic', 'diastolic'], true)) {
                continue;
            }
            $measurements[$label] = $entry->$field;
        }
        $measurements['IMC (kg/m²)'] = $entry->bodyMassIndex() === null ? null : number_format($entry->bodyMassIndex(), 2, '.', '');
        $details = [
            'Antecedentes y alergias' => [
                'Antecedentes' => $entry->medical_history,
                'Estado de alergias' => \App\Models\Patient::ALLERGY_OPTIONS[$entry->allergy_status] ?? null,
                'Alergias reportadas' => $entry->allergies,
            ],
            'Anamnesis y examen' => [
                'Tiempo de enfermedad' => $entry->illness_duration, 'Forma de inicio' => $entry->onset,
                'Signos y síntomas' => $entry->symptoms, 'Examen físico' => $entry->physical_exam,
            ],
            'Signos vitales y medidas' => $measurements,
        ];
        if ($entry->diagnosis || $entry->treatment) {
            $details['Diagnóstico y tratamiento anteriores'] = ['Diagnóstico' => $entry->diagnosis, 'Tratamiento' => $entry->treatment];
        }
    @endphp
    <p class="text-body-secondary">Registrado por {{ $entry->author->name }}</p>
    <div class="row g-3 mb-3">
        @foreach ($details as $title => $fields)
            <section class="col-lg-6">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <h2 class="h5">{{ $title }}</h2>
                    <dl class="row mb-0">
                        @foreach ($fields as $label => $value)
                            <dt class="col-sm-5">{{ $label }}</dt>
                            <dd class="col-sm-7 text-break" style="white-space: pre-line">{{ $value ?? '—' }}</dd>
                        @endforeach
                    </dl>
                </div></div>
            </section>
        @endforeach
    </div>
    @if ($entry->diagnoses->isNotEmpty())
        <section class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h5">Diagnóstico CIE-10 y tratamiento</h2>
                <ul class="list-group list-group-flush">
                    @foreach ($entry->diagnoses as $diagnosis)
                        <li class="list-group-item px-0">
                            <strong style="white-space: pre-line">{{ $diagnosis->code->code }} · {{ $diagnosis->clinical_description ?? $diagnosis->code->description }}</strong>
                            <p class="mb-0 mt-1 text-break" style="white-space: pre-line">{{ $diagnosis->treatment }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif
    @if ($stamp)
        <section class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h5">Sello médico</h2>
                <img src="{{ $stamp }}" alt="Sello de {{ $entry->author->name }}" class="d-block bg-white border rounded p-2 mb-2"
                    style="max-width: 12rem; max-height: 7rem">
                <div class="text-body-secondary">{{ $entry->author->name }}</div>
            </div>
        </section>
    @endif
    @include('clinical-history.actions')
</div>
@endsection
