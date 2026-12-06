@extends('layouts.app')

@section('content')
<div class="container">
    @php
        $localDate = $entry->occurred_at->copy()->setTimezone('America/Lima');
        $value = fn ($field) => old($field, $entry->$field);
        $allergyStatus = $value('allergy_status');
        $pressure = ($value('systolic') !== null || $value('diastolic') !== null) ? ($value('systolic').'/'.$value('diastolic')) : '';
    @endphp
    <header class="configuration-header mb-4">
        <div class="configuration-heading">
            <a class="configuration-back" href="{{ route('clinical-history.index', $order->id) }}"><i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i> Historia clínica</a>
            <h1 class="mb-1">{{ $entry->is_draft ? 'Editar historia clínica' : 'Editar evolución' }}</h1>
            <p class="mb-0">{{ $order->first_names }} {{ $order->last_names }} · {{ sprintf('OA-%06d', $order->id) }}</p>
        </div>
    </header>
    @include('access.feedback')
    @include('clinical-history.tabs')
    <form class="clinical-entry-form" method="POST" action="{{ route('clinical-history.update', [$order->id, $entry]) }}"
        x-data="{
            allergyStatus: @js($allergyStatus),
            weight: @js($value('weight')),
            height: @js($value('height')),
            get bmi() {
                const weight = Number(this.weight);
                const height = Number(this.height) / 100;
                return weight > 0 && height > 0 ? (weight / (height * height)).toFixed(2) : '—';
            },
            formatPressure(event) {
                const input = event.target;
                const raw = input.value.replace(/[^0-9/]/g, '');
                if (raw.includes('/')) {
                    const [high, ...rest] = raw.split('/');
                    input.value = high.slice(0, 3) + '/' + rest.join('').slice(0, 3);
                } else if (raw.length > 3 || (raw.length === 3 && !event.inputType?.startsWith('delete'))) {
                    input.value = raw.slice(0, 3) + '/' + raw.slice(3, 6);
                } else {
                    input.value = raw;
                }
            }
        }">
        @csrf
        @method('PUT')
        <div class="row g-3 align-items-start">
        <div class="col-lg-6 d-grid gap-3">
        <section class="card border-0 shadow-sm"><div class="card-body">
            <h2 class="h5 mb-3">Fecha, antecedentes y alergias</h2>
            <div class="row g-3">
                <div class="col-sm-6">
                    <label class="form-label" for="clinical-date">Fecha *</label>
                    <input class="form-control" type="date" id="clinical-date" name="date" required max="{{ today('America/Lima')->toDateString() }}" value="{{ old('date', $localDate->toDateString()) }}">
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="clinical-time">Hora *</label>
                    <input class="form-control" type="time" id="clinical-time" name="time" required value="{{ old('time', $localDate->format('H:i')) }}">
                </div>
                <div class="col-12">
                    <label class="form-label" for="clinical-history-data">Antecedentes</label>
                    <textarea class="form-control" id="clinical-history-data" name="medical_history" rows="2" maxlength="5000">{{ $value('medical_history') }}</textarea>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="clinical-allergy-status">Estado de alergias</label>
                    <select class="form-select" id="clinical-allergy-status" name="allergy_status" x-model="allergyStatus">
                        <option value="">Seleccionar</option>
                        @foreach (\App\Models\Patient::ALLERGY_OPTIONS as $key => $label)
                            <option value="{{ $key }}" @selected($allergyStatus === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6" x-show="allergyStatus === 'reported'">
                    <label class="form-label" for="clinical-allergies">Alergias reportadas</label>
                    <textarea class="form-control" id="clinical-allergies" name="allergies" rows="2" maxlength="3000"
                        :disabled="allergyStatus !== 'reported'" :required="allergyStatus === 'reported'">{{ $value('allergies') }}</textarea>
                </div>
            </div>
        </div></section>
        <section class="card border-0 shadow-sm"><div class="card-body">
            <h2 class="h5 mb-3">Anamnesis y examen físico</h2>
            <div class="row g-3">
                @foreach (['illness_duration' => 'Tiempo de enfermedad (TE)', 'onset' => 'Forma de inicio (FI)'] as $field => $label)
                    <div class="col-sm-6">
                        <label class="form-label" for="clinical-{{ $field }}">{{ $label }}</label>
                        <input class="form-control" type="text" id="clinical-{{ $field }}" name="{{ $field }}" maxlength="180" value="{{ $value($field) }}">
                    </div>
                @endforeach
                @foreach (['symptoms' => 'Signos y síntomas', 'physical_exam' => 'Hallazgos del examen físico'] as $field => $label)
                    <div class="col-md-6">
                        <label class="form-label" for="clinical-{{ $field }}">{{ $label }}</label>
                        <textarea class="form-control" id="clinical-{{ $field }}" name="{{ $field }}" rows="3" maxlength="5000">{{ $value($field) }}</textarea>
                    </div>
                @endforeach
            </div>
        </div></section>
        </div>
        <div class="col-lg-6 d-grid gap-3">
        <section class="card border-0 shadow-sm"><div class="card-body">
            <h2 class="h5 mb-3">Signos vitales y medidas</h2>
            <div class="row g-3">
                <div class="col-6 col-xl-4">
                    <label class="form-label" for="clinical-pressure">Presión arterial (mmHg)</label>
                    <input class="form-control @error('blood_pressure') is-invalid @enderror" id="clinical-pressure" name="blood_pressure"
                        type="text" inputmode="text" maxlength="7" placeholder="120/80" value="{{ old('blood_pressure', $pressure) }}" @input="formatPressure($event)">
                    @error('blood_pressure')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                @foreach (\App\Models\ClinicalEntry::MEASUREMENTS as $field => [$label, $max, $decimal])
                    @continue(in_array($field, ['systolic', 'diastolic'], true))
                    <div class="col-6 col-xl-4">
                        <label class="form-label" for="clinical-{{ $field }}">{{ $label }}</label>
                        <input class="form-control" type="number" id="clinical-{{ $field }}" name="{{ $field }}" min="0" max="{{ $max }}"
                            step="{{ $decimal ? '0.01' : '1' }}" value="{{ $value($field) }}"
                            @if (in_array($field, ['weight', 'height'], true)) x-model.number="{{ $field }}" @endif>
                    </div>
                @endforeach
                <div class="col-6 col-xl-4">
                    <label class="form-label" for="clinical-bmi">IMC (kg/m²)</label>
                    <output class="form-control bg-body-tertiary" id="clinical-bmi" for="clinical-weight clinical-height" x-text="bmi" aria-live="polite">—</output>
                </div>
            </div>
        </div></section>
        <section class="card border-0 shadow-sm"><div class="card-body">
            @include('clinical-history.diagnoses')
        </div></section>
        </div>
        </div>
        <div class="clinical-entry-actions sticky-bottom d-flex flex-wrap gap-2 py-2 mt-3 bg-body border-top"
            style="z-index: 1">
            <button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i>Guardar evolución</button>
            <a class="btn btn-outline-secondary" href="{{ route('clinical-history.index', $order->id) }}">Cancelar</a>
        </div>
    </form>
</div>
@endsection
