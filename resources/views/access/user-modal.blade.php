@php
    $id = 'user-'.($account?->id ?? 'new');
    $bag = $account ? 'user'.$account->id : 'newUser';
    $failed = $errors->getBag($bag)->any();
@endphp
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-title" @if ($failed) data-show-modal @endif>
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
        <form class="modal-content" method="POST" action="{{ $account ? route('access.users.update', $account) : route('access.users.store') }}">
            @csrf
            @if ($account) @method('PATCH') @endif
            <div class="modal-header">
                <h2 class="modal-title h5" id="{{ $id }}-title">{{ $account ? 'Editar datos del usuario' : 'Nuevo usuario' }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                @if ($failed)
                    <ul class="alert alert-danger">
                        @foreach ($errors->getBag($bag)->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                @endif
                <div class="row g-3">
                    @foreach ([['name', 'Nombre completo', 'text', 255], ['username', 'Nombre de usuario', 'text', 40], ['email', 'Correo', 'email', 255]] as [$field, $label, $type, $length])
                        <div class="col-md-6">
                            <label class="form-label" for="{{ $id }}-{{ $field }}">{{ $label }}</label>
                            <input id="{{ $id }}-{{ $field }}" name="{{ $field }}" type="{{ $type }}" maxlength="{{ $length }}" required
                                class="form-control" value="{{ $failed ? old($field) : $account?->$field }}"
                                @if ($field === 'username') pattern="[a-z0-9._\-]+" @endif>
                        </div>
                    @endforeach
                    <div class="col-md-6">
                        <label class="form-label" for="{{ $id }}-password">{{ $account ? 'Nueva contraseña (opcional)' : 'Contraseña' }}</label>
                        <input class="form-control" type="password" name="password" id="{{ $id }}-password" minlength="8" maxlength="72"
                            autocomplete="new-password" @required(!$account)>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="{{ $id }}-confirmation">Confirmar contraseña</label>
                        <input class="form-control" type="password" name="password_confirmation" id="{{ $id }}-confirmation" minlength="8" maxlength="72"
                            autocomplete="new-password" @required(!$account)>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar usuario</button>
            </div>
        </form>
    </div>
</div>
