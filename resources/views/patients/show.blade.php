@extends('layouts.app')

@section('content')
<div class="container">
    @php
        $actor = auth()->user();
        $action = $patient->active ? 'Desactivar' : 'Activar';
    @endphp
    <header class="configuration-header mb-4">
        <div class="configuration-heading">
            <a class="configuration-back" href="{{ route('patients.index') }}"><i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i> Pacientes</a>
            <h1 class="mb-1">{{ $patient->first_names }} {{ $patient->last_names }}</h1>
            <p class="mb-0">{{ \App\Models\Patient::DOCUMENT_TYPES[$patient->document_type] }} {{ $patient->document_number }} · {{ $patient->site->name }}</p>
        </div>
        @if ($actor->hasPermission('patients.edit'))
            <a class="btn btn-info configuration-create" href="{{ route('patients.edit', $patient) }}"><i class="fa-solid fa-pen me-1" aria-hidden="true"></i> Editar ficha</a>
        @endif
    </header>
    @include('access.feedback')
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <span class="badge {{ $patient->active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $patient->active ? 'Paciente activo' : 'Paciente inactivo' }}</span>
        @if ($actor->hasPermission('patients.status'))
            <form method="POST" action="{{ route('patients.status', $patient) }}" data-confirm-action="¿{{ $action }} esta ficha?" data-confirm-label="{{ $action }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="active" value="{{ $patient->active ? '0' : '1' }}">
                <button class="btn btn-sm btn-outline-primary" type="submit">{{ $action }}</button>
            </form>
        @endif
    </div>
    @php
        $sections = [
            'Datos personales' => [
                'Nacimiento' => $patient->birth_date->format('d/m/Y'),
                'Edad' => (int) $patient->birth_date->diffInYears(today('America/Lima')->toDateString()).' años',
                'Sexo' => \App\Models\Patient::SEX_OPTIONS[$patient->sex],
                'Celular' => $patient->phone, 'Correo' => $patient->email, 'Dirección' => $patient->address,
            ],
            'Datos laborales' => [
                'Empresa' => $patient->site->company->legal_name, 'Sede' => $patient->site->name,
                'Vínculo' => \App\Models\Patient::PATIENT_TYPES[$patient->patient_type] ?? null,
                'Contrata' => $patient->contractor, 'Área' => $patient->work_area,
                'Cargo' => $patient->job_title, 'Código interno' => $patient->employee_code,
            ],
            'Contacto de emergencia' => [
                'Nombre' => $patient->emergency_name, 'Relación' => $patient->emergency_relationship, 'Teléfono' => $patient->emergency_phone,
            ],
            'Antecedentes declarados' => [
                'Estado de alergias' => \App\Models\Patient::ALLERGY_OPTIONS[$patient->allergy_status] ?? null,
                'Alergias' => $patient->allergies, 'Antecedentes' => $patient->medical_history,
            ],
        ];
    @endphp
    <div class="row g-3">
        @foreach ($sections as $title => $details)
            <section class="col-lg-6">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <h2 class="h5">{{ $title }}</h2>
                    <dl class="row mb-0">
                        @foreach ($details as $label => $value)
                            <dt class="col-sm-5">{{ $label }}</dt>
                            <dd class="col-sm-7 text-break">{{ $value ?? '—' }}</dd>
                        @endforeach
                    </dl>
                </div></div>
            </section>
        @endforeach
    </div>
</div>
@endsection
