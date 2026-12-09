@extends('layouts.app')

@section('content')
<div class="container configuration-page">
    @php($canEdit = auth()->user()->hasPermission('configuration.edit'))
    <header class="configuration-header mb-4">
        <div class="configuration-heading">
            <a class="configuration-back" href="{{ route('configuration.index') }}"><i class="fa-solid fa-arrow-left me-2"></i>Configuración</a>
            <h1 class="mb-1">Almacenamiento de exámenes auxiliares</h1>
            <p class="mb-0">Configura dónde se guardan los resultados de laboratorio y radiología.</p>
        </div>
    </header>

    @include('access.feedback')

    <div class="row g-3">
        <div class="col-xl-8">
            <section class="card">
                <div class="card-header fw-semibold"><i class="fa-solid fa-hard-drive me-2"></i>Tipo de almacenamiento</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('configuration.google-drive.update') }}" enctype="multipart/form-data" x-data="{ mode: @js(old('storage_mode', $setting?->enabled ? 'google_drive' : 'local')) }">
                        @csrf @method('PUT')
                        <div class="row g-3 mb-3">
                            <div class="col-md-6"><label class="card h-100 p-3"><span class="d-flex gap-2"><input class="form-check-input" type="radio" name="storage_mode" value="local" x-model="mode" @disabled(!$canEdit)><span><strong>Servidor local</strong><small class="d-block text-body-secondary">Recomendado. Disponible inmediatamente y seleccionado por defecto.</small></span></span></label></div>
                            <div class="col-md-6"><label class="card h-100 p-3"><span class="d-flex gap-2"><input class="form-check-input" type="radio" name="storage_mode" value="google_drive" x-model="mode" @disabled(!$canEdit)><span><strong>Google Drive</strong><small class="d-block text-body-secondary">Opcional. Requiere cuenta de servicio con almacenamiento disponible.</small></span></span></label></div>
                        </div>
                        <div class="alert alert-info" x-show="mode === 'local'">
                            <i class="fa-solid fa-folder-tree me-1"></i>Los archivos se guardarán de forma privada como <strong>Paciente / Fecha / Laboratorio o Radiología</strong>. Las imágenes se optimizan en alta calidad y los PDF se comprimen cuando el servidor lo permite.
                        </div>
                        <div x-show="mode === 'google_drive'" x-cloak>
                        <div class="mb-3">
                            <label class="form-label" for="root-folder-id">ID de la carpeta principal</label>
                            <input class="form-control @error('root_folder_id') is-invalid @enderror" id="root-folder-id" name="root_folder_id" value="{{ old('root_folder_id', $setting?->root_folder_id) }}" maxlength="255" placeholder="Ejemplo: 1AbCdEfGhIjKlMnOp" @readonly(!$canEdit)>
                            @error('root_folder_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Abre la carpeta en Drive y copia el texto que aparece después de <code>/folders/</code> en la dirección.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="drive-credentials">Archivo JSON de la cuenta de servicio</label>
                            @if($setting?->credentials_path)
                                <div class="alert alert-success py-2"><i class="fa-solid fa-shield-halved me-1"></i>Credencial protegida registrada para <strong>{{ $setting->service_account_email }}</strong>.</div>
                            @endif
                            <input class="form-control @error('credentials') is-invalid @enderror" id="drive-credentials" name="credentials" type="file" accept=".json,application/json" @disabled(!$canEdit)>
                            @error('credentials')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Si ya existe una credencial, deja este campo vacío. Solo selecciona otro JSON para reemplazarla.</div>
                        </div>
                        </div>
                        @if($canEdit)<button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i>Guardar configuración</button>@endif
                    </form>
                </div>
            </section>
        </div>
        <div class="col-xl-4">
            <section class="card h-100">
                <div class="card-header fw-semibold">Estado</div>
                <div class="card-body">
                    @if(!$setting?->enabled)
                        <div class="alert alert-success py-2"><strong>Almacenamiento local activo</strong><div>Los archivos se guardan de forma privada en este servidor.</div></div>
                    @elseif($setting?->last_tested_at)
                        <div class="alert alert-{{ $setting->last_test_succeeded ? 'success' : 'danger' }} py-2">
                            <strong>{{ $setting->last_test_succeeded ? 'Conexión correcta' : 'Conexión fallida' }}</strong>
                            <div>{{ $setting->last_test_message }}</div>
                            <small>{{ $setting->last_tested_at->timezone('America/Lima')->format('d/m/Y H:i') }}</small>
                        </div>
                    @else
                        <p class="text-body-secondary">La conexión todavía no ha sido probada.</p>
                    @endif
                    @if($canEdit && $setting?->enabled && $setting?->credentials_path && $setting?->root_folder_id)
                        <form method="POST" action="{{ route('configuration.google-drive.test') }}">@csrf
                            <button class="btn btn-outline-primary w-100" type="submit"><i class="fa-solid fa-plug-circle-check me-1"></i>Probar conexión</button>
                        </form>
                    @endif
                    @if($setting?->enabled)<hr>
                    <p class="small mb-1"><strong>Antes de probar:</strong></p>
                    <ol class="small ps-3 mb-0">
                        <li>Activa Google Drive API.</li>
                        <li>Crea una cuenta de servicio y descarga su JSON.</li>
                        <li>Comparte la carpeta principal como Editor con el correo mostrado.</li>
                    </ol>
                    @endif
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
