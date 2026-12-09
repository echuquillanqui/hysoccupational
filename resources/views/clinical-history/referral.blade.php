@if ($canEditReferral)
    @php($field = fn (string $name, $fallback = null) => old($name, $referral?->$name ?? ($referralDefaults[$name] ?? $fallback)))
    <form class="card border-0 shadow-sm mb-3" method="POST" action="{{ route('clinical-history.referral.save', $order->id) }}">
        @csrf
        @method('PUT')
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h2 class="h6 mb-1">{{ $referral ? 'Editar hoja de referencia' : 'Nueva hoja de referencia' }}</h2>
                <p class="small text-body-secondary mb-0">Los datos de la última evolución se cargan como propuesta y pueden modificarse.</p>
            </div>
            <span class="badge text-bg-light border">HCL {{ $order->document_number }}</span>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-sm-4">
                    <label class="form-label" for="referral-date">Fecha *</label>
                    <input class="form-control" id="referral-date" type="date" name="referred_on" max="{{ \App\Support\WorkSite::date() }}"
                        value="{{ $field('referred_on', \App\Support\WorkSite::date()) }}" required>
                </div>
                <div class="col-sm-8 col-lg-4">
                    <label class="form-label" for="referral-destination">Establecimiento de destino</label>
                    <input class="form-control" id="referral-destination" name="destination" maxlength="180" value="{{ $field('destination') }}" placeholder="Hospital o clínica receptora">
                </div>
                <div class="col-sm-12 col-lg-4">
                    <label class="form-label" for="referral-specialty">Servicio o especialidad</label>
                    <input class="form-control" id="referral-specialty" name="specialty" maxlength="180" value="{{ $field('specialty') }}" placeholder="Ej. Traumatología">
                </div>

                <div class="col-lg-6">
                    <label class="form-label" for="referral-anamnesis">Anamnesis *</label>
                    <textarea class="form-control" id="referral-anamnesis" name="anamnesis" rows="5" maxlength="5000" required>{{ $field('anamnesis') }}</textarea>
                </div>
                <div class="col-lg-6">
                    <label class="form-label" for="referral-background">Antecedentes</label>
                    <textarea class="form-control" id="referral-background" name="medical_background" rows="5" maxlength="5000">{{ $field('medical_background') }}</textarea>
                </div>

                <div class="col-12"><h3 class="h6 mb-0 border-bottom pb-2">Funciones vitales</h3></div>
                <div class="col-6 col-md">
                    <label class="form-label" for="referral-pressure">PA</label>
                    <input class="form-control" id="referral-pressure" name="blood_pressure" maxlength="20" value="{{ $field('blood_pressure') }}" placeholder="120/80">
                </div>
                <div class="col-6 col-md">
                    <label class="form-label" for="referral-heart">FC (lpm)</label>
                    <input class="form-control" id="referral-heart" type="number" name="heart_rate" min="1" max="300" value="{{ $field('heart_rate') }}">
                </div>
                <div class="col-6 col-md">
                    <label class="form-label" for="referral-respiratory">FR (rpm)</label>
                    <input class="form-control" id="referral-respiratory" type="number" name="respiratory_rate" min="1" max="100" value="{{ $field('respiratory_rate') }}">
                </div>
                <div class="col-6 col-md">
                    <label class="form-label" for="referral-temperature">T° (°C)</label>
                    <input class="form-control" id="referral-temperature" type="number" name="temperature" min="25" max="45" step="0.1" value="{{ $field('temperature') }}">
                </div>
                <div class="col-6 col-md">
                    <label class="form-label" for="referral-oxygen">Sat. O₂ (%)</label>
                    <input class="form-control" id="referral-oxygen" type="number" name="oxygen_saturation" min="1" max="100" step="0.01" value="{{ $field('oxygen_saturation') }}">
                </div>

                <div class="col-12">
                    <label class="form-label" for="referral-exam">Examen físico</label>
                    <textarea class="form-control" id="referral-exam" name="physical_exam" rows="4" maxlength="5000">{{ $field('physical_exam') }}</textarea>
                </div>
                <div class="col-lg-6">
                    <label class="form-label" for="referral-diagnoses">Diagnósticos *</label>
                    <textarea class="form-control" id="referral-diagnoses" name="diagnoses" rows="5" maxlength="5000" required>{{ $field('diagnoses') }}</textarea>
                </div>
                <div class="col-lg-6">
                    <label class="form-label" for="referral-treatment">Tratamiento realizado</label>
                    <textarea class="form-control" id="referral-treatment" name="treatment" rows="5" maxlength="5000">{{ $field('treatment') }}</textarea>
                </div>
                <div class="col-lg-8">
                    <label class="form-label" for="referral-request">Se solicita *</label>
                    <textarea class="form-control" id="referral-request" name="requested_service" rows="4" maxlength="5000" required placeholder="Evaluación, procedimiento o atención solicitada">{{ $field('requested_service') }}</textarea>
                </div>
                <div class="col-lg-4">
                    <label class="form-label" for="referral-receiver">Médico que recepciona</label>
                    <input class="form-control" id="referral-receiver" name="receiving_doctor" maxlength="180" value="{{ $field('receiving_doctor') }}" placeholder="Puede dejarse en blanco">
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end">
            <button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i>Guardar referencia</button>
        </div>
    </form>
@endif

@if ($referral)
    @php($number = sprintf('REF-%06d', $referral->id))
    @php($download = route('clinical-history.referral.pdf', $order->id))
    <section class="card border-0 shadow-sm">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div><h2 class="h6 mb-1">Hoja de referencia {{ $number }}</h2><p class="small text-body-secondary mb-0">{{ $referral->destination ?: 'Destino pendiente' }}{{ $referral->specialty ? ' · '.$referral->specialty : '' }}</p></div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#clinical-pdf-preview"
                    data-pdf-preview="{{ route('clinical-history.referral.pdf', ['order' => $order->id, 'preview' => 1]) }}"
                    data-pdf-download="{{ $download }}" data-pdf-title="Hoja de referencia · {{ $number }}">
                    <i class="fa-solid fa-eye me-1" aria-hidden="true"></i>Vista previa
                </button>
                <a class="btn btn-sm btn-primary" href="{{ $download }}"><i class="fa-solid fa-file-pdf me-1" aria-hidden="true"></i>Descargar PDF A4</a>
            </div>
        </div>
    </section>
    @include('clinical-history.preview-modal')
@elseif (!$canEditReferral)
    <p class="alert alert-secondary">Esta atención no tiene una hoja de referencia registrada.</p>
@endif
