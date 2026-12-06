@php
    $invalid = $errors->getBag($bag)->any();
@endphp
<div class="modal fade" id="{{ $bag }}" tabindex="-1" aria-labelledby="{{ $bag }}-title" @if ($invalid) data-show-modal @endif>
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-md-down">
        <form class="modal-content configuration-modal" method="POST" action="{{ $patient ? route('patients.update', $patient) : route('patients.store') }}"
            x-data="{ submitting: false }"
            @submit="if (submitting) { $event.preventDefault() } else { submitting = true }">
            @csrf
            @if ($patient) @method('PUT') @endif
            <input type="hidden" name="for_order" value="1">
            <input type="hidden" name="patient_modal" value="1">
            <div class="modal-header">
                <h2 id="{{ $bag }}-title" class="modal-title h5">{{ $patient ? 'Editar paciente' : 'Nuevo paciente' }}</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body bg-body-tertiary">
                @if ($invalid)
                    <ul class="alert alert-danger">
                        @foreach ($errors->getBag($bag)->all() as $message)<li>{{ $message }}</li>@endforeach
                    </ul>
                @endif
                @include('patients.fields', ['prefix' => $bag, 'identityOnly' => true])
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary" :disabled="submitting">
                    <i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i> Guardar y seleccionar
                </button>
            </div>
        </form>
    </div>
</div>
