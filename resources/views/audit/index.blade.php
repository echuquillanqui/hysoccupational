@extends('layouts.app')

@section('content')
<div class="container">
    <header class="configuration-header mb-4"><div class="configuration-heading"><h1 class="mb-1">Auditoría del sistema</h1><p class="mb-0">Registro inalterable de operaciones críticas, responsables y datos modificados.</p></div></header>
    <form class="card crm-filter-bar border-0 shadow-sm mb-3" method="GET" action="{{ route('audit.index') }}"
        x-data="{ period: @js($dates->period), apply() { this.$nextTick(() => this.$el.requestSubmit()) } }"
        @input.debounce.400ms="if (['search', 'text'].includes($event.target.type)) apply()" @change="apply()">
        <div class="card-body row g-3 align-items-end">
            <div class="col-lg-3"><label class="form-label" for="audit-q">Buscar</label><input id="audit-q" class="form-control" name="q" value="{{ request('q') }}" placeholder="Registro, descripción o IP"></div>
            <div class="col-lg-2"><label class="form-label" for="audit-user">Usuario</label><select id="audit-user" class="form-select" name="user_id"><option value="">Todos</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected((string)request('user_id') === (string)$user->id)>{{ $user->name }}</option>@endforeach</select></div>
            <div class="col-lg-2"><label class="form-label" for="audit-module">Módulo</label><select id="audit-module" class="form-select" name="module"><option value="">Todos</option>@foreach($modules as $module)<option @selected(request('module') === $module)>{{ $module }}</option>@endforeach</select></div>
            <div class="col-lg-2"><label class="form-label" for="audit-action">Acción</label><select id="audit-action" class="form-select" name="action"><option value="">Todas</option>@foreach($actions as $action)<option @selected(request('action') === $action)>{{ $action }}</option>@endforeach</select></div>
            <div class="col-lg-3 d-flex align-items-end"><a class="btn btn-outline-secondary" href="{{ route('audit.index') }}"><i class="fa-solid fa-eraser me-1"></i>Limpiar filtros</a></div>
            <div class="col-md-3"><label class="form-label" for="audit-period">Periodo</label><select id="audit-period" class="form-select" name="period" x-model="period">@foreach(\App\Support\DateRange::PERIODS as $value => $label)<option value="{{ $value }}" @selected($dates->period === $value)>{{ $label }}</option>@endforeach</select></div>
            <div class="col-md-3" x-show="period === 'date'" x-cloak><label class="form-label" for="audit-date">Fecha</label><input id="audit-date" class="form-control" type="date" name="date" value="{{ $dates->parameters()['date'] ?? '' }}" :disabled="period !== 'date'"></div>
            <div class="col-md-3" x-show="period === 'custom'" x-cloak><label class="form-label" for="audit-from">Desde</label><input id="audit-from" class="form-control" type="date" name="from" value="{{ $dates->parameters()['from'] ?? '' }}" :disabled="period !== 'custom'"></div>
            <div class="col-md-3" x-show="period === 'custom'" x-cloak><label class="form-label" for="audit-to">Hasta</label><input id="audit-to" class="form-control" type="date" name="to" value="{{ $dates->parameters()['to'] ?? '' }}" :disabled="period !== 'custom'"></div>
        </div>
    </form>
    <section class="card border-0 shadow-sm overflow-hidden">
        <div class="table-responsive"><table class="table configuration-table align-middle mb-0">
            <thead class="table-primary"><tr><th>Fecha y hora</th><th>Usuario</th><th>Módulo / acción</th><th>Registro</th><th>Origen</th><th></th></tr></thead>
            <tbody>@forelse($logs as $log)<tr>
                <td><span class="configuration-mobile-label">Fecha</span>{{ $log->created_at->timezone('America/Lima')->format('d/m/Y H:i:s') }}</td>
                <td><span class="configuration-mobile-label">Usuario</span><strong>{{ $log->user?->name ?? 'Usuario eliminado' }}</strong><small class="d-block text-body-secondary">{{ $log->user?->username }}</small></td>
                <td><span class="configuration-mobile-label">Operación</span>{{ $log->module }}<small class="d-block"><span class="badge text-bg-info">{{ str_replace('_', ' ', $log->action) }}</span> {{ $log->description }}</small></td>
                <td><span class="configuration-mobile-label">Registro</span>{{ $log->resource_type ?: '—' }}@if($log->resource_id)<strong> #{{ $log->resource_id }}</strong>@endif<small class="d-block text-body-secondary">{{ $log->site?->name }}</small></td>
                <td><span class="configuration-mobile-label">Origen</span>{{ $log->ip_address ?: '—' }}<small class="d-block text-body-secondary">{{ $log->browser }}</small></td>
                <td class="configuration-row-actions"><button class="btn btn-sm btn-outline-primary" type="button" data-audit-detail="{{ route('audit.show', $log) }}"><i class="fa-solid fa-eye me-1"></i>Detalle</button></td>
            </tr>@empty<tr><td class="configuration-empty" colspan="6">No se encontraron eventos para los filtros seleccionados.</td></tr>@endforelse</tbody>
        </table></div>
    </section>
    <div class="mt-3">{{ $logs->links('pagination::bootstrap-5') }}</div>
</div>

<div class="modal fade" id="audit-detail-modal" tabindex="-1" aria-labelledby="audit-detail-title"><div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><h2 class="modal-title h5" id="audit-detail-title">Detalle de auditoría</h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
    <div class="modal-body"><p class="small text-body-secondary" data-audit-meta></p><div class="row g-3"><div class="col-lg-6"><h3 class="h6">Antes</h3><pre class="bg-body-tertiary border rounded p-3 small overflow-auto" data-audit-before>—</pre></div><div class="col-lg-6"><h3 class="h6">Después / datos enviados</h3><pre class="bg-body-tertiary border rounded p-3 small overflow-auto" data-audit-after>—</pre></div></div></div>
</div></div></div>
@endsection
