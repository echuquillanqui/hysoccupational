@extends('layouts.app')

@section('content')
<div class="container">
    @php($actor = auth()->user())
    <header class="configuration-header mb-3">
        <div class="configuration-heading"><h1 class="mb-1">Equipos y averías</h1><p class="mb-0">{{ $site->company->legal_name }} · {{ $site->name }}</p></div>
        <div class="d-flex flex-wrap gap-2">
            @if ($actor->hasPermission('equipment-support.create'))
                <button class="btn btn-info" data-bs-toggle="modal" data-bs-target="#equipment-new"><i class="fa-solid fa-computer me-1"></i>Nuevo equipo</button>
            @endif
            @if ($actor->hasAnyPermission('equipment-support.create', 'equipment-support.edit'))
                <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#category-new"><i class="fa-solid fa-tag me-1"></i>Nueva categoría</button>
                <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#area-new"><i class="fa-solid fa-building me-1"></i>Nueva área</button>
            @endif
            @if ($actor->hasPermission('equipment-support.report'))
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#incident-new"><i class="fa-solid fa-triangle-exclamation me-1"></i>Reportar avería</button>
            @endif
        </div>
    </header>
    @include('access.feedback')

    <div class="row g-3 mb-3">
        @foreach([['Equipos activos',$stats['equipment'],'fa-computer','primary'],['Averiados / mantenimiento',$stats['faulty'],'fa-screwdriver-wrench','warning'],['Averías pendientes',$stats['open'],'fa-clipboard-list','info'],['Urgentes',$stats['urgent'],'fa-triangle-exclamation','danger']] as [$label,$value,$icon,$color])
            <div class="col-6 col-xl-3"><div class="card border-0 shadow-sm h-100"><div class="card-body d-flex align-items-center gap-3"><span class="text-{{ $color }} fs-3"><i class="fa-solid {{ $icon }}"></i></span><div><div class="fs-4 fw-bold">{{ $value }}</div><div class="small text-body-secondary">{{ $label }}</div></div></div></div></div>
        @endforeach
    </div>

    <nav class="nav nav-pills mb-3" aria-label="Equipos y averías">
        @foreach (['equipment' => ['fa-computer', 'Equipos'], 'incidents' => ['fa-screwdriver-wrench', 'Averías'], 'types' => ['fa-tags', 'Tipos de caso']] as $key => [$icon, $label])
            @if ($key !== 'types' || $actor->hasPermission('equipment-support.types'))
                <a class="nav-link {{ $tab === $key ? 'active' : '' }}" href="{{ route('equipment-support.index', ['tab' => $key]) }}">
                    <i class="fa-solid {{ $icon }} me-1"></i>{{ $label }}
                </a>
            @endif
        @endforeach
    </nav>

    @if ($tab !== 'types')
        @include('shared.date-filter', [
            'url' => route('equipment-support.index'), 'preserve' => ['tab' => $tab],
            'label' => $tab === 'incidents' ? 'Fecha de reporte' : 'Fecha de registro',
            'searchField' => ['label' => $tab === 'incidents' ? 'Avería o equipo' : 'Equipo, código o serie', 'value' => $search, 'max' => 180, 'placeholder' => 'Escribe para buscar'],
            'statusField' => ['value' => $status, 'options' => ['' => 'Todos'] + ($tab === 'incidents' ? \App\Models\EquipmentIncident::STATUSES : \App\Models\EquipmentAsset::STATUSES)],
        ])
        @if($actor->hasPermission('equipment-support.export'))
            <div class="d-flex justify-content-end gap-2 mb-3">
                @foreach(['xlsx'=>['fa-file-excel','Excel'],'pdf'=>['fa-file-pdf','PDF']] as $format=>[$icon,$label])
                    <a class="btn btn-outline-primary" href="{{ route('equipment-support.export',['format'=>$format,'tab'=>$tab,'q'=>$search,'status'=>$status] + $dates->parameters()) }}"><i class="fa-solid {{ $icon }} me-1"></i>{{ $label }}</a>
                @endforeach
            </div>
        @endif
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body pb-2 d-flex justify-content-between align-items-center">
            <h2 class="h5 mb-0">{{ $tab === 'equipment' ? 'Inventario de equipos' : ($tab === 'incidents' ? 'Registro de averías' : 'Catálogo de tipos de caso') }}</h2>
            @if ($tab === 'types' && $actor->hasPermission('equipment-support.types'))
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#type-new"><i class="fa-solid fa-plus me-1"></i>Nuevo tipo</button>
            @endif
        </div>
        <div class="table-responsive" tabindex="0">
            <table class="table align-middle mb-0">
                @if ($tab === 'equipment')
                    <thead class="table-light"><tr><th>Código</th><th>Equipo</th><th>Área / ubicación</th><th>Personal encargado</th><th>Estado</th><th>Averías</th><th>Opciones</th></tr></thead>
                    <tbody>@forelse ($rows as $item)
                        <tr><td class="fw-semibold">{{ $item->code }}</td><th>{{ $item->name }}<small class="d-block fw-normal text-body-secondary">{{ $item->category }} · {{ trim($item->brand.' '.$item->model) ?: 'Sin marca/modelo' }}@if($item->serial_number) · S/N {{ $item->serial_number }}@endif</small></th>
                        <td>{{ $item->equipmentArea?->name ?: '—' }}<small class="d-block text-body-secondary">{{ $item->location ?: '—' }}</small></td><td>{{ $item->responsibleUser?->name ?: ($item->responsible ?: '—') }}</td>
                        <td><span class="badge text-bg-{{ ['operational'=>'success','faulty'=>'danger','maintenance'=>'warning','retired'=>'secondary'][$item->status] ?? 'light' }}">{{ \App\Models\EquipmentAsset::STATUSES[$item->status] }}</span></td>
                        <td>{{ $item->incidents_count }}</td><td>@if($actor->hasPermission('equipment-support.edit'))<button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#equipment-{{ $item->id }}"><i class="fa-solid fa-pen me-1"></i>Editar</button>@endif</td></tr>
                    @empty<tr><td colspan="7" class="text-center text-body-secondary py-4">No se encontraron equipos en esta sede.</td></tr>@endforelse</tbody>
                @elseif ($tab === 'incidents')
                    <thead class="table-light"><tr><th>Avería</th><th>Equipo</th><th>Prioridad</th><th>Estado</th><th>Asignado</th><th>Reporte</th><th></th></tr></thead>
                    <tbody>@forelse ($rows as $item)
                        <tr><th>AV-{{ str_pad($item->id, 6, '0', STR_PAD_LEFT) }}<small class="d-block fw-normal">{{ $item->subject }}</small><small class="d-block fw-normal text-body-secondary">{{ $item->caseType?->name ?? 'Sin tipo' }} · {{ $item->comments_count }} seguimiento(s)</small></th>
                        <td>{{ $item->asset->name }}<small class="d-block text-body-secondary">{{ $item->asset->code }}</small></td>
                        <td><span class="badge text-bg-{{ ['low'=>'secondary','medium'=>'info','high'=>'warning','urgent'=>'danger'][$item->priority] }}">{{ \App\Models\EquipmentIncident::PRIORITIES[$item->priority] }}</span></td>
                        <td>{{ \App\Models\EquipmentIncident::STATUSES[$item->status] }}</td><td>{{ $item->assignee?->name ?? 'Sin asignar' }}</td><td>{{ $item->reported_at->format('d/m/Y H:i') }}</td>
                        <td><a class="btn btn-sm btn-primary" href="{{ route('equipment-support.show', $item) }}">Ver detalle</a></td></tr>
                    @empty<tr><td colspan="7" class="text-center text-body-secondary py-4">No se encontraron averías en esta sede.</td></tr>@endforelse</tbody>
                @else
                    <thead class="table-light"><tr><th>Tipo de caso</th><th>Descripción</th><th>Estado</th><th></th></tr></thead>
                    <tbody>@forelse($rows as $item)<tr><th>{{ $item->name }}</th><td>{{ $item->description ?: '—' }}</td><td><span class="badge text-bg-{{ $item->active ? 'success' : 'secondary' }}">{{ $item->active ? 'Activo' : 'Inactivo' }}</span></td><td>@if($actor->hasPermission('equipment-support.types'))<button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#type-{{ $item->id }}">Editar</button>@endif</td></tr>
                    @empty<tr><td colspan="4" class="text-center text-body-secondary py-4">No hay tipos de caso registrados.</td></tr>@endforelse</tbody>
                @endif
            </table>
        </div>
    </div>
    {{ $rows->links('pagination::bootstrap-5') }}

    @if ($actor->hasPermission('equipment-support.create'))
        @include('equipment-support.partials.equipment-modal', ['item' => null])
    @endif
    @if ($actor->hasAnyPermission('equipment-support.create', 'equipment-support.edit'))
        @include('equipment-support.partials.category-modal')
        @include('equipment-support.partials.area-modal')
    @endif
    @if ($tab === 'equipment' && $actor->hasPermission('equipment-support.edit'))
        @foreach($rows as $item) @include('equipment-support.partials.equipment-modal') @endforeach
    @endif
    @if ($actor->hasPermission('equipment-support.report'))
        @include('equipment-support.partials.incident-modal')
    @endif
    @if ($actor->hasPermission('equipment-support.types'))
        @include('equipment-support.partials.type-modal', ['item' => null])
        @if($tab === 'types') @foreach($rows as $item) @include('equipment-support.partials.type-modal') @endforeach @endif
    @endif
</div>
@endsection
