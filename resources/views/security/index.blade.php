@extends('layouts.app')

@section('content')
<div class="container">
    <header class="configuration-header mb-4">
        <div class="configuration-heading"><h1 class="mb-1">Seguridad · Respaldos</h1><p class="mb-0">Respaldos protegidos de la base de datos y los archivos del sistema.</p></div>
    </header>
    @include('access.feedback')

    <form method="POST" action="{{ route('security.schedule.update') }}">
        @csrf @method('PUT')
        <div class="row g-3 mb-3">
            @foreach(['database' => ['fa-database', 'Base de datos', 'Incluye estructura, usuarios, pacientes, historias, inventario y demás registros.'], 'files' => ['fa-folder-tree', 'Exámenes auxiliares', 'Incluye únicamente las carpetas de pacientes con sus imágenes y PDF, conservando la nomenclatura por fecha y categoría.']] as $type => [$icon, $title, $description])
                <div class="col-lg-6">
                    <section class="card border-0 shadow-sm h-100">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex gap-3 align-items-start mb-3">
                                <span class="fs-3 text-primary"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i></span>
                                <div><h2 class="h5 mb-1">Respaldo de {{ mb_strtolower($title) }}</h2><p class="text-body-secondary mb-0">{{ $description }}</p></div>
                            </div>
                            <label class="form-label fw-semibold" for="{{ $type }}-frequency">Programación automática</label>
                            <select class="form-select mb-3" id="{{ $type }}-frequency" name="{{ $type }}_frequency">
                                @foreach(\App\Support\BackupManager::FREQUENCIES as $value => $label)<option value="{{ $value }}" @selected($settings->{$type.'_frequency'} === $value)>{{ $label }}</option>@endforeach
                            </select>
                            <p class="small text-body-secondary">Último respaldo automático: {{ $settings->{$type.'_last_run_at'} ? \Illuminate\Support\Carbon::parse($settings->{$type.'_last_run_at'})->setTimezone('America/Lima')->format('d/m/Y H:i') : 'Aún no ejecutado' }}</p>
                            <button class="btn btn-outline-primary mt-auto" type="submit" form="manual-{{ $type }}"><i class="fa-solid fa-download me-1"></i>Crear y descargar ahora</button>
                        </div>
                    </section>
                </div>
            @endforeach
        </div>
        <div class="d-flex justify-content-end mb-4"><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i>Guardar programación</button></div>
    </form>
    @foreach(['database', 'files'] as $type)<form id="manual-{{ $type }}" method="POST" action="{{ route('security.backups.create', $type) }}">@csrf</form>@endforeach

    <section class="card border-0 shadow-sm">
        <div class="card-header"><h2 class="h5 mb-0">Respaldos disponibles</h2></div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light"><tr><th>Fecha</th><th>Contenido</th><th>Frecuencia</th><th>Tamaño</th><th>Descarga</th></tr></thead>
                <tbody>
                    @forelse($records as $record)
                        <tr><td class="text-nowrap">{{ $record->created_at->format('d/m/Y H:i') }}</td><td>{{ $record->type === 'database' ? 'Base de datos' : 'Exámenes auxiliares' }}</td><td>{{ ['manual'=>'Manual','daily'=>'Diario','weekly'=>'Semanal','monthly'=>'Mensual'][$record->frequency] ?? ucfirst($record->frequency) }}</td><td>{{ number_format($record->size / 1048576, 2) }} MB</td><td><a class="btn btn-sm btn-outline-primary" href="{{ route('security.backups.download', [$record->type, $record->frequency, $record->file]) }}"><i class="fa-solid fa-download me-1"></i>Descargar</a></td></tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-body-secondary py-4">Todavía no se generaron respaldos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <p class="alert alert-info mt-3 mb-0"><i class="fa-solid fa-circle-info me-1"></i>Para los respaldos automáticos, el servidor debe ejecutar <code>php artisan schedule:run</code> cada minuto mediante cron.</p>
</div>
@endsection
