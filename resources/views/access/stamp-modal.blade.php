@php($bag = 'stamp'.$account->id)
<div class="modal fade" id="stamp-{{ $account->id }}" tabindex="-1" aria-labelledby="stamp-title-{{ $account->id }}"
    @if($errors->getBag($bag)->any()) data-show-modal @endif>
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <form class="modal-content configuration-modal" method="POST" enctype="multipart/form-data" action="{{ route('access.users.stamp.store', $account) }}">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title h5" id="stamp-title-{{ $account->id }}">Sello médico</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="fw-semibold mb-2">{{ $account->name }}</p>
                @if ($account->medical_stamp_path)
                    <img class="d-block border rounded bg-white p-2 mb-3" style="max-width: 12rem; max-height: 7rem"
                        src="{{ route('access.users.stamp.show', $account) }}" alt="Sello actual" loading="lazy">
                @endif
                <label class="form-label" for="stamp-file-{{ $account->id }}">Imagen del sello</label>
                <input id="stamp-file-{{ $account->id }}" type="file" name="stamp" class="form-control @error('stamp', $bag) is-invalid @enderror"
                    accept="image/png,image/jpeg,image/webp" required aria-describedby="stamp-help-{{ $account->id }}">
                <div class="form-text" id="stamp-help-{{ $account->id }}">PNG, JPG o WebP de hasta 2 MB.</div>
                @error('stamp', $bag)<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancelar</button>
                <button class="btn btn-primary" type="submit">Guardar sello</button>
            </div>
        </form>
    </div>
</div>
