@extends('layouts.app')

@section('content')
<div class="container">
    @php
        $back = $fromOrder ? route('attention-orders.create', $patient ? ['patient' => $patient->id] : []) : ($patient ? route('patients.show', $patient) : route('patients.index'));
        $kind = old('patient_type', $patient?->patient_type ?? 'employee');
        $allergy = old('allergy_status', $patient?->allergy_status ?? 'unknown');
    @endphp
    <header class="configuration-header mb-4">
        <div class="configuration-heading">
            <a class="configuration-back" href="{{ $back }}"><i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i> {{ $fromOrder ? 'Nueva orden de atención' : ($patient ? 'Ficha del paciente' : 'Pacientes') }}</a>
            <h1 class="mb-0">{{ $patient ? 'Editar paciente' : 'Registrar paciente' }}</h1>
        </div>
    </header>
    @include('access.feedback')
    @if ($sites->isEmpty())
        <p class="alert alert-info">Registra una sede o solicita que te asignen una para poder continuar.</p>
    @else
        <form method="POST" action="{{ $patient ? route('patients.update', $patient) : route('patients.store') }}"
            x-data="{ kind: @js($kind), allergy: @js($allergy) }">
            @csrf
            @if ($fromOrder)<input type="hidden" name="for_order" value="1">@endif
            @if ($patient) @method('PUT') @endif
            @include('patients.fields', ['prefix' => 'patient', 'bag' => 'default'])
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i> Guardar paciente</button>
                <a class="btn btn-outline-secondary" href="{{ $back }}">Cancelar</a>
            </div>
        </form>
    @endif
</div>
@endsection
