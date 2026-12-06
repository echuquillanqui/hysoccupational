@extends('layouts.app')

@section('content')
<div class="container">
    @php
        $actor = auth()->user();
        $record = $record ?? null;
        $affiliation = old('affiliation', $record?->affiliation ?? match ($patient?->patient_type) {
            'employee' => 'kolpa', 'contractor' => 'contractor', default => '',
        });
        $attentionDate = old('attention_date', $record?->attention_date ?? now('America/Lima')->toDateString());
    @endphp
    <header class="configuration-header mb-4">
        <div class="configuration-heading">
            <a class="configuration-back" href="{{ route('attention-orders.index') }}"><i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i> Órdenes de atención</a>
            <h1 class="mb-1">{{ $record ? 'Editar orden '.sprintf('OA-%06d', $record->id) : 'Nueva orden de atención' }}</h1>
            <p class="mb-0">{{ $site->company->legal_name }} · {{ $site->name }}</p>
        </div>
        @if ($record)
            <div class="text-md-end">
                <small class="d-block text-white-50">Fecha y hora de registro</small>
                <strong><i class="fa-regular fa-calendar me-1" aria-hidden="true"></i>{{ \Illuminate\Support\Carbon::parse($record->created_at, 'UTC')->setTimezone('America/Lima')->format('d/m/Y') }}</strong>
                <span class="ms-2"><i class="fa-regular fa-clock me-1" aria-hidden="true"></i>{{ \Illuminate\Support\Carbon::parse($record->created_at, 'UTC')->setTimezone('America/Lima')->format('H:i:s') }}</span>
            </div>
        @else
            <div class="text-md-end" x-data="{
                date: @js(now('America/Lima')->format('d/m/Y')),
                time: @js(now('America/Lima')->format('H:i:s')),
                timer: null,
                refresh() {
                    const current = new Date();
                    this.date = new Intl.DateTimeFormat('es-PE', { timeZone: 'America/Lima', day: '2-digit', month: '2-digit', year: 'numeric' }).format(current);
                    this.time = new Intl.DateTimeFormat('es-PE', { timeZone: 'America/Lima', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false }).format(current);
                },
                destroy() { clearInterval(this.timer) }
            }" x-init="refresh(); timer = setInterval(() => refresh(), 1000)">
                <small class="d-block text-white-50">Fecha y hora actual · Lima</small>
                <strong><i class="fa-regular fa-calendar me-1" aria-hidden="true"></i><span x-text="date">{{ now('America/Lima')->format('d/m/Y') }}</span></strong>
                <span class="ms-2"><i class="fa-regular fa-clock me-1" aria-hidden="true"></i><span x-text="time">{{ now('America/Lima')->format('H:i:s') }}</span></span>
            </div>
        @endif
    </header>
    @include('access.feedback')
    @if (!$patient)
        <section class="card border-0 shadow-sm" x-data="{
            query: @js($search),
            endpoint: @js(route('attention-orders.search', [], false)),
            results: [],
            loading: false,
            searched: false,
            failed: false,
            async lookup() {
                const term = this.query.trim();
                this.results = [];
                this.searched = false;
                this.failed = false;
                this.loading = term.length >= 2;
                if (!this.loading) return;
                try {
                    const response = await fetch(this.endpoint + '?' + new URLSearchParams({ q: term }), { headers: { Accept: 'application/json' } });
                    if (!response.ok) throw new Error('Búsqueda no disponible');
                    const matches = await response.json();
                    if (this.query.trim() !== term) return;
                    this.results = matches;
                    this.searched = true;
                } catch {
                    if (this.query.trim() === term) this.failed = true;
                } finally {
                    if (this.query.trim() === term) this.loading = false;
                }
            }
        }">
            <div class="card-header bg-white d-flex flex-wrap gap-2 align-items-center justify-content-between">
                <h2 class="h5 mb-0"><i class="fa-solid fa-user me-2 text-primary" aria-hidden="true"></i>Datos del paciente</h2>
                @if ($actor->hasPermission('patients.view') && $actor->hasPermission('patients.create'))
                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#orderPatientNew">
                        <i class="fa-solid fa-user-plus me-1" aria-hidden="true"></i> Nuevo paciente
                    </button>
                @endif
            </div>
            <div class="card-body">
                <form class="d-flex flex-wrap gap-2 align-items-end mb-3" method="GET" action="{{ route('attention-orders.create') }}" @submit.prevent="lookup()">
                    <div class="flex-grow-1">
                        <label for="search-patient" class="form-label">Buscar por documento o nombre</label>
                        <input id="search-patient" class="form-control" type="search" name="q" minlength="2" maxlength="100" value="{{ $search }}" required
                            x-model="query" @input.debounce.250ms="lookup()" placeholder="Escribe al menos 2 caracteres" autocomplete="off">
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass me-1" aria-hidden="true"></i> Buscar</button>
                </form>
                <div x-cloak aria-live="polite">
                    <p class="small text-body-secondary mb-2" x-show="loading">Buscando pacientes…</p>
                    <p class="small text-danger mb-2" x-show="failed">No se pudo realizar la búsqueda. Intenta otra vez.</p>
                    <p class="small text-body-secondary mb-2" x-show="searched && !results.length">No se encontraron pacientes activos.</p>
                    <ul class="list-group" x-show="results.length">
                        <template x-for="result in results" :key="result.id">
                            <li class="list-group-item attention-patient-result position-relative d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span><strong x-text="result.name"></strong><small class="d-block text-body-secondary" x-text="result.document"></small></span>
                                <a class="btn btn-sm btn-outline-primary stretched-link" :href="result.url" :aria-label="'Seleccionar a ' + result.name">Seleccionar</a>
                            </li>
                        </template>
                    </ul>
                </div>
                @if ($search !== '')
                    <ul class="list-group" x-show="query === @js($search) && !searched && !loading && !failed">
                        @forelse ($matches as $match)
                            <li class="list-group-item attention-patient-result position-relative d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span><strong>{{ $match->last_names }}, {{ $match->first_names }}</strong><small class="d-block text-body-secondary">{{ $match->document_number }}</small></span>
                                <a class="btn btn-sm btn-outline-primary stretched-link" href="{{ route('attention-orders.create', ['patient' => $match->id]) }}"
                                    aria-label="Seleccionar a {{ $match->last_names }}, {{ $match->first_names }}">Seleccionar</a>
                            </li>
                        @empty
                            <li class="list-group-item text-body-secondary">No se encontraron pacientes activos con esa búsqueda.</li>
                        @endforelse
                    </ul>
                @endif
            </div>
        </section>
    @else
        <form class="card attention-order-card shadow-sm" method="POST" action="{{ $record ? route('attention-orders.update', $record->id) : route('attention-orders.store') }}"
            x-data="{ affiliation: @js($affiliation) }">
            @csrf
            @if ($record) @method('PUT') @endif
            <input type="hidden" name="site_id" value="{{ $site->id }}">
            @if (!$record)<input type="hidden" name="patient_id" value="{{ $patient->id }}">@endif
            <div class="card-header bg-white d-flex flex-wrap gap-2 align-items-center justify-content-between">
                <h2 class="h5 mb-0"><i class="fa-solid fa-user me-2 text-primary" aria-hidden="true"></i>Datos del paciente</h2>
                <div class="d-flex flex-wrap gap-2">
                    @if (!$record && $actor->hasPermission('patients.view') && $actor->hasPermission('patients.create'))
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#orderPatientNew">Nuevo paciente</button>
                    @endif
                    @if (!$record && $actor->hasPermission('patients.view') && $actor->hasPermission('patients.edit'))
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#orderPatientEdit">Editar seleccionado</button>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <div class="attention-order-patient d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div><h2 class="h5 mb-1">{{ $patient->first_names }} {{ $patient->last_names }}</h2><div class="text-body-secondary">{{ \App\Models\Patient::DOCUMENT_TYPES[$patient->document_type] }} {{ $patient->document_number }}</div></div>
                    @if (!$record)<a class="btn btn-sm btn-outline-primary" href="{{ route('attention-orders.create') }}">Cambiar paciente</a>@endif
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6 col-lg-4 col-xl-3">
                        <label class="form-label" for="order-attention-date">Fecha de atención *</label>
                        @if ($record)
                            <input class="form-control" id="order-attention-date" type="date" value="{{ $attentionDate }}" disabled>
                        @else
                            <input class="form-control @error('attention_date') is-invalid @enderror" id="order-attention-date"
                                type="date" name="attention_date" value="{{ $attentionDate }}" max="{{ now('America/Lima')->toDateString() }}" required>
                            @error('attention_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @endif
                        <div class="form-text">La fecha y hora real de registro se conservan para auditoría.</div>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6 col-xl">
                        <label for="order-affiliation" class="form-label">Vínculo laboral *</label>
                        <select class="form-select" required id="order-affiliation" name="affiliation" x-model="affiliation">
                            <option value="" @selected($affiliation === '')>Seleccionar</option>
                            <option value="kolpa" @selected($affiliation === 'kolpa')>KOLPA</option>
                            <option value="contractor" @selected($affiliation === 'contractor')>CONTRATA</option>
                        </select>
                    </div>
                    <fieldset class="col-md-6 col-xl" x-show="affiliation === 'contractor'" :disabled="affiliation !== 'contractor'" x-cloak>
                        @include('attention-orders.catalog-select', [
                            'field' => 'contractor', 'label' => 'Contrata', 'kind' => 'contractor', 'names' => $contractorNames,
                            'placeholder' => 'Nombre de la contrata', 'column' => '', 'required' => true, 'maxLength' => 180,
                        ])
                    </fieldset>
                    @include('attention-orders.catalog-select', [
                        'field' => 'work_area', 'label' => 'Área de trabajo', 'kind' => 'area', 'names' => $areaNames, 'placeholder' => 'Ej. Mina o Superficie',
                    ])
                    @include('attention-orders.catalog-select', [
                        'field' => 'job_title', 'label' => 'Puesto de trabajo', 'kind' => 'position', 'names' => $jobNames, 'placeholder' => 'Ej. Operador de mina',
                    ])
                    <div class="col-12">
                        <label class="form-label" for="order-reason">Motivo de atención</label>
                        <textarea class="form-control" id="order-reason" name="reason" maxlength="500" rows="2">{{ old('reason', $record?->reason) }}</textarea>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white">
                <button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i> {{ $record ? 'Guardar cambios' : 'Guardar orden' }}</button>
                @if ($record)<a class="btn btn-outline-secondary" href="{{ route('attention-orders.show', $record->id) }}">Cancelar</a>@endif
            </div>
        </form>
    @endif
    @if (!$record && $actor->hasPermission('patients.view') && $actor->hasPermission('patients.create'))
        @include('attention-orders.patient-modal', ['patient' => null, 'bag' => 'orderPatientNew', 'sites' => collect([$site])])
    @endif
    @if (!$record && $patient && $actor->hasPermission('patients.view') && $actor->hasPermission('patients.edit'))
        @include('attention-orders.patient-modal', ['bag' => 'orderPatientEdit', 'sites' => collect([$site])])
    @endif
</div>
@endsection
