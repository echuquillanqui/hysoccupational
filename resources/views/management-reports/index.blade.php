@extends('layouts.app')
@section('content')
<div class="container-fluid py-3" x-data="managementReportBuilder(@js($catalog), @js($preset), '{{ route('management-reports.preview') }}', '{{ csrf_token() }}')">
    <header class="configuration-header mb-3"><div class="configuration-heading"><h1 class="mb-1">Constructor de reportes</h1><p class="mb-0">Crea tablas dinámicas y gráficos con información autorizada del sistema.</p></div></header>
    @include('access.feedback')
    <div class="row g-3">
        <div class="col-xl-4">
            <section class="card border-0 shadow-sm mb-3"><div class="card-header"><h2 class="h5 mb-0">Configuración</h2></div><div class="card-body d-grid gap-3">
                <div><label class="form-label" for="pivot-source">Fuente</label><select id="pivot-source" class="form-select" x-model="form.source" @change="sourceChanged()"><template x-for="(item,key) in catalog"><option :value="key" x-text="item.label"></option></template></select></div>
                <div><label class="form-label" for="pivot-dimension">Agrupar por</label><select id="pivot-dimension" class="form-select" x-model="form.dimension"><template x-for="(label,key) in catalog[form.source].dimensions"><option :value="key" x-text="label"></option></template></select></div>
                <div><label class="form-label" for="pivot-metric">Métrica</label><select id="pivot-metric" class="form-select" x-model="form.metric"><template x-for="(label,key) in catalog[form.source].metrics"><option :value="key" x-text="label"></option></template></select></div>
                <div><label class="form-label" for="pivot-chart">Gráfico</label><select id="pivot-chart" class="form-select" x-model="form.chart_type"><option value="bar">Barras</option><option value="line">Líneas</option><option value="doughnut">Circular</option></select></div>
                <div class="row g-2"><div class="col-6"><label class="form-label" for="pivot-from">Desde</label><input id="pivot-from" class="form-control" type="date" x-model="form.date_from"></div><div class="col-6"><label class="form-label" for="pivot-to">Hasta</label><input id="pivot-to" class="form-control" type="date" x-model="form.date_to"></div></div>
                <div><label class="form-label" for="pivot-care">Tipo de atención</label><select id="pivot-care" class="form-select" x-model="form.care_type"><option value="">Todos</option><option value="emergency">Emergencia</option><option value="urgency">Urgencia</option><option value="consultation">Consulta</option><option value="accident">Accidente</option></select></div>
                <div><label class="form-label" for="pivot-limit">Máximo de resultados</label><select id="pivot-limit" class="form-select" x-model.number="form.limit"><option>5</option><option>10</option><option>20</option><option>50</option></select></div>
                <p class="small text-body-secondary mb-0"><i class="fa-solid fa-bolt me-1"></i>La vista previa se actualiza automáticamente.</p>
            </div></section>
            @if(auth()->user()->hasPermission('dashboard.reports.create'))
            <form class="card border-0 shadow-sm" method="POST" action="{{ route('management-reports.store') }}">@csrf
                <div class="card-body"><label class="form-label" for="report-name">Nombre del reporte</label><input id="report-name" class="form-control mb-2" name="name" maxlength="120" required placeholder="Ej. Diagnósticos frecuentes del mes">
                    <template x-for="(value,key) in form"><input type="hidden" :name="key" :value="value"></template>
                    <button class="btn btn-primary w-100" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i>Guardar reporte</button></div>
            </form>
            @endif
        </div>
        <div class="col-xl-8">
            <section class="card border-0 shadow-sm mb-3"><div class="card-body"><div class="d-flex justify-content-between"><div><h2 class="h5 mb-1" x-text="metricLabel"></h2><p class="small text-body-secondary" x-text="loading ? 'Actualizando…' : `${rows.length} grupos · Total ${total}`"></p></div><span class="badge text-bg-primary align-self-start">Vista previa</span></div>
                <div style="height:390px"><canvas x-ref="chart" aria-label="Gráfico del reporte"></canvas></div>
                <div class="table-responsive mt-3"><table class="table table-sm align-middle"><thead><tr><th>Grupo</th><th class="text-end">Valor</th><th class="text-end">%</th></tr></thead><tbody><template x-for="row in rows"><tr><td x-text="row.label"></td><td class="text-end" x-text="row.value"></td><td class="text-end" x-text="total ? `${(row.value*100/total).toFixed(1)}%` : '0%' "></td></tr></template><tr x-show="!rows.length"><td colspan="3" class="text-center text-body-secondary py-4">No hay información para los filtros seleccionados.</td></tr></tbody></table></div>
            </div></section>
            <section class="card border-0 shadow-sm"><div class="card-header d-flex justify-content-between"><h2 class="h5 mb-0">Mis reportes</h2><span class="badge text-bg-secondary">{{ $reports->count() }}</span></div><div class="list-group list-group-flush">
                @forelse($reports as $report)<div class="list-group-item d-flex flex-wrap align-items-center gap-2"><button type="button" class="btn btn-link text-start flex-grow-1 text-decoration-none" data-report='@json($report->definition)' @click="load(JSON.parse($el.dataset.report))"><strong>{{ $report->name }}</strong><small class="d-block text-body-secondary">{{ $catalog[$report->definition['source']]['label'] ?? 'Reporte' }} · {{ $report->updated_at->format('d/m/Y H:i') }}</small></button>
                    @if(auth()->user()->hasPermission('dashboard.reports.create'))<form method="POST" action="{{ route('management-reports.publish',$report) }}">@csrf @method('PATCH')<button class="btn btn-sm {{ $report->published_at ? 'btn-primary' : 'btn-outline-primary' }}" title="{{ $report->published_at ? 'Quitar del Panel Gerencial' : 'Mostrar en el Panel Gerencial' }}"><i class="fa-solid fa-chart-column me-1"></i>{{ $report->published_at ? 'En panel' : 'Publicar' }}</button></form>@endif
                    @if(auth()->user()->hasPermission('dashboard.reports.export'))<a class="btn btn-sm btn-outline-danger" href="{{ route('management-reports.pdf',$report) }}" title="Descargar gráfica y datos en PDF"><i class="fa-solid fa-file-pdf"></i></a>@endif
                    @if(auth()->user()->hasPermission('dashboard.reports.export'))<a class="btn btn-sm btn-outline-success" href="{{ route('management-reports.export',$report) }}"><i class="fa-solid fa-file-excel"></i></a>@endif
                    @if(auth()->user()->hasPermission('dashboard.reports.delete'))<form method="POST" action="{{ route('management-reports.destroy',$report) }}" data-confirm-action="¿Eliminar este reporte?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button></form>@endif
                </div>@empty<div class="p-4 text-center text-body-secondary">Aún no guardaste reportes.</div>@endforelse
            </div></section>
        </div>
    </div>
</div>
@endsection
