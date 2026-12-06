<div class="modal fade" id="{{ $bag }}" tabindex="-1" aria-labelledby="{{ $bag }}-title"
    @if ($errors->getBag($bag)->any()) data-show-modal @endif>
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form class="modal-content configuration-modal" method="POST" action="{{ $url }}" @if ($label === 'empresa') enctype="multipart/form-data" @endif>
            @csrf
            @if ($editing) @method('PUT') @endif
            <div class="modal-header">
                <h2 class="modal-title h5" id="{{ $bag }}-title">{{ $editing ? 'Editar' : 'Registrar' }} {{ $label }}</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">@include('configuration.fields')</div>
                @if ($label === 'empresa')
                    <div class="mt-3">
                        <label for="{{ $bag }}-logo" class="form-label">{{ !empty($record?->logo_path) ? 'Reemplazar logo' : 'Logo de la empresa' }}</label>
                        @if (!empty($record?->logo_path))
                            <div class="mb-2"><img src="{{ route('configuration.companies.logo', $record) }}" width="96" height="48" class="object-fit-contain border rounded" alt="Logo actual"></div>
                        @endif
                        <input id="{{ $bag }}-logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp"
                            class="form-control @error('logo', $bag) is-invalid @enderror" aria-describedby="{{ $bag }}-logo-help">
                        <div class="form-text" id="{{ $bag }}-logo-help">PNG, JPG o WebP. Hasta 2 MB.</div>
                        @error('logo', $bag)<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">{{ $editing ? 'Guardar cambios' : 'Guardar '.$label }}</button>
            </div>
        </form>
    </div>
</div>
