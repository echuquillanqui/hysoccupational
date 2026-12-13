@extends('layouts.app')

@section('content')
<div class="container">
    <header class="configuration-header mb-4">
        <div class="configuration-heading"><h1 class="mb-1">Seguridad · Sistema</h1><p class="mb-0">Restauración de respaldos y operaciones críticas del sistema.</p></div>
    </header>
    @include('access.feedback')

    <section class="card border-warning">
        <div class="card-header"><h2 class="h5 mb-0"><i class="fa-solid fa-upload me-2 text-warning"></i>Restaurar un respaldo</h2></div>
        <div class="card-body">
            <p class="text-body-secondary">Carga uno de los archivos ZIP descargados desde Seguridad → Respaldos del sistema. Antes de reemplazar la información actual se generará automáticamente un nuevo respaldo de seguridad.</p>
            <div class="row g-3">
                @foreach(['database' => ['Base de datos', 'Restaura usuarios, pacientes, historias, inventario y toda la información registrada.'], 'files' => ['Exámenes auxiliares', 'Restaura las carpetas de pacientes con sus imágenes y archivos PDF.']] as $type => [$title, $description])
                    <div class="col-lg-6"><form class="border rounded p-3 h-100" method="POST" action="{{ route('security.restore', $type) }}" enctype="multipart/form-data">@csrf
                        <h3 class="h6">{{ $title }}</h3><p class="small text-body-secondary">{{ $description }}</p>
                        <label class="form-label" for="restore-{{ $type }}-file">Archivo ZIP</label>
                        <input class="form-control mb-3" id="restore-{{ $type }}-file" type="file" name="backup" accept=".zip,application/zip" required>
                        <label class="form-label" for="restore-{{ $type }}-confirmation">Escribe <code>RESTAURAR RESPALDO</code></label>
                        <input class="form-control mb-3" id="restore-{{ $type }}-confirmation" name="confirmation" autocomplete="off" required>
                        <label class="form-label" for="restore-{{ $type }}-password">Contraseña actual</label>
                        <input class="form-control mb-3" id="restore-{{ $type }}-password" type="password" name="current_password" autocomplete="current-password" required>
                        <button class="btn btn-warning" type="submit"><i class="fa-solid fa-upload me-1"></i>Restaurar {{ mb_strtolower($title) }}</button>
                    </form></div>
                @endforeach
            </div>
            @error('backup')<div class="alert alert-danger mt-3 mb-0">{{ $message }}</div>@enderror
        </div>
    </section>

    <section class="card border-danger mt-4">
        <div class="card-header text-bg-danger"><h2 class="h5 mb-0"><i class="fa-solid fa-triangle-exclamation me-2"></i>Zona crítica</h2></div>
        <div class="card-body">
            <h3 class="h5">Volver el sistema a cero</h3>
            <p class="mb-2">Elimina pacientes, órdenes, historias clínicas, medicamentos, inventario, contratistas, sedes, usuarios, auditoría y demás información operativa.</p>
            <p class="fw-semibold mb-3">Se conservará únicamente tu usuario administrador. Antes del reinicio se crearán respaldos automáticos de la base de datos y los exámenes auxiliares.</p>
            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#system-reset-modal"><i class="fa-solid fa-power-off me-1"></i>Reiniciar sistema</button>
        </div>
    </section>
</div>

<div class="modal fade" id="system-reset-modal" tabindex="-1" aria-labelledby="system-reset-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-danger">
        <form method="POST" action="{{ route('security.reset') }}">@csrf
            <div class="modal-header text-bg-danger"><h2 class="modal-title fs-5" id="system-reset-title">Confirmar reinicio total</h2><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <div class="modal-body">
                <div class="alert alert-danger"><strong>Esta acción no se puede deshacer.</strong> Los respaldos quedarán disponibles en Seguridad.</div>
                <label class="form-label fw-semibold" for="reset-confirmation">Escribe <code>REINICIAR SISTEMA</code></label>
                <input class="form-control @error('confirmation') is-invalid @enderror" id="reset-confirmation" name="confirmation" autocomplete="off" required>
                @error('confirmation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <label class="form-label fw-semibold mt-3" for="reset-password">Contraseña actual</label>
                <input class="form-control @error('current_password') is-invalid @enderror" id="reset-password" type="password" name="current_password" autocomplete="current-password" required>
                @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button><button type="submit" class="btn btn-danger"><i class="fa-solid fa-power-off me-1"></i>Reiniciar definitivamente</button></div>
        </form>
    </div></div>
</div>
@if($errors->has('confirmation') || $errors->has('current_password'))
<script>document.addEventListener('DOMContentLoaded', () => bootstrap.Modal.getOrCreateInstance(document.getElementById('system-reset-modal')).show());</script>
@endif
@endsection
