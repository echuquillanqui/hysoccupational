@php
    $fieldValue = fn ($key, $default = null) => $errors->getBag($bag)->any() ? old($key, $default) : $default;
@endphp
<section class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <h2 class="h5 mb-3"><i class="fa-solid fa-id-card me-2 text-primary" aria-hidden="true"></i>Identificación y contacto</h2>
        <div class="row g-3">
            <div class="col-md-6">
                <label for="{{ $prefix }}-site" class="form-label">Empresa y sede *</label>
                <input id="{{ $prefix }}-site" class="form-control" readonly value="{{ $sites->sole()->company->legal_name }} · {{ $sites->sole()->name }}">
                <input type="hidden" name="site_id" value="{{ $sites->sole()->id }}">
            </div>
            <div class="col-md-6">
                <label for="{{ $prefix }}-document-type" class="form-label">Tipo de documento *</label>
                <select class="form-select" id="{{ $prefix }}-document-type" name="document_type" required>
                    @foreach (\App\Models\Patient::DOCUMENT_TYPES as $value => $label)
                        <option value="{{ $value }}" @selected($fieldValue('document_type', $patient?->document_type ?? 'dni') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @include('configuration.fields', ['bag' => $bag, 'fieldPrefix' => $prefix, 'record' => $patient, 'fields' => [
                ['document_number', 'Número de documento', 'text', 24, true],
                ['first_names', 'Nombres', 'text', 100, true],
                ['last_names', 'Apellidos', 'text', 120, true],
            ]])
            <div class="col-md-6">
                <label for="{{ $prefix }}-birth-date" class="form-label">Fecha de nacimiento *</label>
                <input id="{{ $prefix }}-birth-date" class="form-control" type="date" name="birth_date" required
                    min="1900-01-01" max="{{ today('America/Lima')->toDateString() }}" value="{{ $fieldValue('birth_date', $patient?->birth_date?->toDateString()) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="{{ $prefix }}-sex">Sexo *</label>
                <select class="form-select" id="{{ $prefix }}-sex" name="sex" required>
                    @foreach (\App\Models\Patient::SEX_OPTIONS as $value => $label)
                        <option value="{{ $value }}" @selected($fieldValue('sex', $patient?->sex ?? 'unspecified') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @include('configuration.fields', ['bag' => $bag, 'fieldPrefix' => $prefix, 'record' => $patient, 'fields' => [
                ['phone', 'Celular', 'tel', 30, false], ['email', 'Correo', 'email', 180, false],
                ['address', 'Dirección', 'text', 250, false],
            ]])
        </div>
    </div>
</section>
@unless ($identityOnly ?? false)
<section class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <h2 class="h5 mb-3"><i class="fa-solid fa-briefcase me-2 text-primary" aria-hidden="true"></i>Datos laborales</h2>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="{{ $prefix }}-kind">Vínculo con la empresa *</label>
                <select class="form-select" id="{{ $prefix }}-kind" name="patient_type" x-model="kind" required>
                    @foreach (\App\Models\Patient::PATIENT_TYPES as $value => $label)
                        <option value="{{ $value }}" @selected($kind === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6" x-show="kind === 'contractor'">
                <label for="{{ $prefix }}-contractor" class="form-label">Contrata *</label>
                <input id="{{ $prefix }}-contractor" class="form-control" name="contractor" maxlength="180" list="{{ $prefix }}-contractors"
                    value="{{ $fieldValue('contractor', $patient?->contractor) }}" :required="kind === 'contractor'" :disabled="kind !== 'contractor'">
            </div>
            @include('configuration.fields', ['bag' => $bag, 'fieldPrefix' => $prefix, 'record' => $patient, 'lists' => ['job_title' => $prefix.'-positions', 'work_area' => $prefix.'-areas'], 'fields' => [
                ['work_area', 'Área de trabajo', 'text', 120, false], ['job_title', 'Cargo', 'text', 120, false],
                ['employee_code', 'Código interno', 'text', 40, false],
            ]])
            <datalist id="{{ $prefix }}-contractors">@foreach ($contractorNames as $name)<option value="{{ $name }}"></option>@endforeach</datalist>
            <datalist id="{{ $prefix }}-positions">@foreach ($jobNames as $name)<option value="{{ $name }}"></option>@endforeach</datalist>
            <datalist id="{{ $prefix }}-areas">@foreach ($areaNames as $name)<option value="{{ $name }}"></option>@endforeach</datalist>
        </div>
    </div>
</section>
<section class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <h2 class="h5 mb-3"><i class="fa-solid fa-phone me-2 text-primary" aria-hidden="true"></i>Contacto de emergencia</h2>
        <div class="row g-3">
            @include('configuration.fields', ['bag' => $bag, 'fieldPrefix' => $prefix, 'record' => $patient, 'fields' => [
                ['emergency_name', 'Nombre completo', 'text', 140, false],
                ['emergency_relationship', 'Parentesco o relación', 'text', 60, false],
                ['emergency_phone', 'Teléfono de emergencia', 'tel', 30, false],
            ]])
        </div>
    </div>
</section>
<section class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <h2 class="h5 mb-3"><i class="fa-solid fa-notes-medical me-2 text-primary" aria-hidden="true"></i>Antecedentes declarados</h2>
        <label class="form-label" for="{{ $prefix }}-allergy-status">Estado de alergias</label>
        <select class="form-select mb-3" id="{{ $prefix }}-allergy-status" name="allergy_status" x-model="allergy">
            @foreach (\App\Models\Patient::ALLERGY_OPTIONS as $value => $label)
                <option value="{{ $value }}" @selected($allergy === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <div class="mb-3" x-show="allergy === 'reported'">
            <label class="form-label" for="{{ $prefix }}-allergies">Alergias reportadas *</label>
            <textarea class="form-control" id="{{ $prefix }}-allergies" name="allergies" rows="2" maxlength="3000"
                :required="allergy === 'reported'" :disabled="allergy !== 'reported'">{{ $fieldValue('allergies', $patient?->allergies) }}</textarea>
        </div>
        <label class="form-label" for="{{ $prefix }}-history">Antecedentes relevantes</label>
        <textarea class="form-control" id="{{ $prefix }}-history" name="medical_history" rows="3" maxlength="5000">{{ $fieldValue('medical_history', $patient?->medical_history) }}</textarea>
    </div>
</section>
@endunless
