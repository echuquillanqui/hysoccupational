@extends('layouts.app')

@section('content')
<div class="container">
    @php($actor = auth()->user())
    <header class="configuration-header mb-4">
        <div class="configuration-heading">
            <h1 class="mb-1">Logística</h1>
            <p class="mb-0">Inventario, movimientos y solicitudes de medicamentos</p>
        </div>
        @if ($site && ($tab === 'inventario' || ($tab === 'botiquines' && $botiquinView === 'productos')) && $actor->hasPermission('logistics.create'))
            <button type="button" class="btn btn-info configuration-create" data-bs-toggle="modal" data-bs-target="#medicationNew">
                <i class="fa-solid fa-plus me-1" aria-hidden="true"></i> {{ $tab === 'botiquines' ? 'Registrar artículo' : 'Registrar medicamento' }}
            </button>
        @endif
    </header>
    @include('access.feedback')
    @if (!$site)
        <p class="alert alert-info">Todavía no tienes una sede disponible para gestionar el inventario.</p>
        @if ($actor->hasPermission('configuration.view'))
            <a href="{{ route('configuration.index') }}" class="btn btn-outline-primary">Ir a empresas y sedes</a>
        @endif
    @else
        @if ($alerts)
            <div class="alert alert-warning" role="status">
                <i class="fa-solid fa-triangle-exclamation me-1" aria-hidden="true"></i>
                {{ $alerts }} {{ $alerts === 1 ? 'medicamento activo en alerta de stock' : 'medicamentos activos en alerta de stock' }}.
                <a class="alert-link" href="{{ route('logistics.index', ['site' => $site->id, 'tab' => 'solicitudes']) }}">Ver solicitudes</a>
            </div>
        @endif
        @if (session('logistics_alert'))
            <span hidden data-toast-warning>{{ session('logistics_alert') }}</span>
        @endif
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <nav class="nav nav-pills flex-wrap" aria-label="Logística">
                @foreach (['inventario' => ['fa-capsules', 'Medicamentos'], 'botiquines' => ['fa-kit-medical', 'Botiquines'], 'movimientos' => ['fa-right-left', 'Movimientos'], 'solicitudes' => ['fa-file-circle-plus', 'Solicitudes'], 'recepcion' => ['fa-box-open', 'Recepción']] as $key => [$icon, $label])
                    @continue($key === 'recepcion' && !$actor->hasPermission('logistics.receipt'))
                    <a class="nav-link {{ $tab === $key ? 'active' : '' }}" href="{{ route('logistics.index', ['site' => $site->id, 'tab' => $key] + $dates->parameters()) }}" @if ($tab === $key) aria-current="page" @endif>
                        <i class="fa-solid {{ $icon }} me-1" aria-hidden="true"></i>{{ $label }}
                    </a>
                @endforeach
                @if($actor->hasPermission('logistics.dispatch'))<a class="nav-link" href="{{ route('logistics.dispatch.index') }}"><i class="fa-solid fa-warehouse me-1"></i>Almacén de despacho</a>@endif
            </nav>
            @if (!$newRequest && $tab !== 'recepcion' && !($tab === 'botiquines' && $botiquinView !== 'productos') && $actor->hasPermission('logistics.export'))
                <div class="d-flex gap-2">
                    @foreach (['xlsx' => ['fa-file-excel', 'Excel'], 'pdf' => ['fa-file-pdf', 'PDF']] as $format => [$icon, $label])
                        <a class="btn btn-outline-primary" href="{{ route('logistics.export', ['site' => $site, 'format' => $format, 'tab' => $tab] + ($tab === 'inventario' && $search !== '' ? ['q' => $search] : []) + $dates->parameters()) }}">
                            <i class="fa-solid {{ $icon }} me-1" aria-hidden="true"></i>{{ $label }}
                        </a>
                    @endforeach
                </div>
            @endif
            @if($tab === 'inventario' && $actor->hasPermission('logistics.create'))
                <div class="d-flex gap-2"><a class="btn btn-outline-primary" href="{{ route('logistics.medications.template',$site) }}"><i class="fa-solid fa-download me-1"></i>Plantilla Excel</a><button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#medicationImport"><i class="fa-solid fa-file-import me-1"></i>Importar Excel</button></div>
            @endif
        </div>

        @if ($tab === 'botiquines')
            <nav class="nav nav-tabs mb-3" aria-label="Gestión de botiquines">
                @foreach(['productos' => ['fa-boxes-stacked', 'Productos para botiquines'], 'implementar' => ['fa-kit-medical', 'Implementar botiquín'], 'historial' => ['fa-clock-rotate-left', 'Implementaciones']] as $key => [$icon, $label])
                    @continue($key === 'implementar' && !$actor->hasPermission('logistics.movement'))
                    <a class="nav-link {{ $botiquinView === $key ? 'active' : '' }}" href="{{ route('logistics.index', ['site' => $site->id, 'tab' => 'botiquines', 'botiquin_view' => $key]) }}">
                        <i class="fa-solid {{ $icon }} me-1"></i>{{ $label }}
                    </a>
                @endforeach
            </nav>
        @endif

        @if ($tab === 'solicitudes' && $actor->hasPermission('logistics.request'))
            <nav class="nav nav-tabs mb-3" aria-label="Vistas de solicitudes">
                <a class="nav-link {{ !$newRequest ? 'active' : '' }}" href="{{ route('logistics.index', ['site' => $site->id, 'tab' => 'solicitudes']) }}">Historial de solicitudes</a>
                <a class="nav-link {{ $newRequest ? 'active' : '' }}" href="{{ route('logistics.index', ['site' => $site->id, 'tab' => 'solicitudes', 'mode' => 'new']) }}">
                    <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Nueva solicitud
                </a>
            </nav>
        @endif

        @if ($tab === 'botiquines' && $botiquinView === 'implementar')
            @include('logistics.first-aid-implementation-form')
        @elseif ($tab === 'botiquines' && $botiquinView === 'historial')
            @include('logistics.first-aid-implementations')
        @elseif ($newRequest)
            @include('logistics.request-form')
        @elseif ($tab === 'recepcion')
            @include('logistics.receipt-list')
        @else
        @include('shared.date-filter', [
            'url' => route('logistics.index'), 'preserve' => ['site' => $site->id, 'tab' => $tab, 'botiquin_view' => $tab === 'botiquines' ? $botiquinView : null],
            'label' => $tab === 'movimientos' ? 'Fecha del movimiento' : 'Fecha de registro',
            'searchField' => in_array($tab, ['inventario', 'botiquines'], true) ? [
                'label' => $tab === 'botiquines' ? 'Nombre del artículo' : 'Nombre del medicamento', 'value' => $search, 'max' => 180,
                'placeholder' => $tab === 'botiquines' ? 'Ej. Gasa estéril' : 'Ej. Paracetamol',
            ] : null,
        ])
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body pb-2"><h2 class="h5">{{ match ($tab) {
                'movimientos' => 'Historial de entradas y salidas',
                'solicitudes' => 'Solicitudes registradas',
                'botiquines' => 'Inventario para implementación de botiquines',
                default => 'Inventario de medicamentos',
            } }}</h2></div>
            @if ($inventoryValue)
                <div class="px-3 pb-2 small">
                    <strong>Valorización de la sede: S/ {{ number_format($inventoryValue->total ?? 0, 2) }}</strong>
                    @if ($inventoryValue->unpriced)
                        <span class="text-body-secondary ms-2">{{ $inventoryValue->unpriced }} con existencias y costo pendiente.</span>
                    @endif
                </div>
            @endif
            <div class="table-responsive" tabindex="0" aria-label="Registros de logística">
                <table class="table align-middle mb-0">
                    @if (in_array($tab, ['inventario', 'botiquines'], true))
                        <thead class="table-light"><tr><th>Código</th><th>{{ $tab === 'botiquines' ? 'Artículo de botiquín' : 'Medicamento' }}</th><th>Mínimo</th><th>Stock actual</th>
                            @if ($canValueStock)<th>Costo unitario</th><th>Valorización</th>@endif
                            <th>Estado</th><th>Opciones</th></tr></thead>
                        <tbody>
                            @forelse ($rows as $item)
                                <tr>
                                    <td class="small text-break" style="min-width: 9rem">{{ $item->code }}</td>
                                    <th scope="row">{{ $item->description }}<div class="small fw-normal text-body-secondary">{{ $item->presentation }}</div></th>
                                    <td>{{ $item->minimum_stock }}</td>
                                    <td>
                                        <span class="badge {{ $item->active && $item->stock <= $item->minimum_stock ? 'text-bg-warning' : 'text-bg-light' }}">
                                            @if ($item->active && $item->stock <= $item->minimum_stock)<i class="fa-solid fa-triangle-exclamation me-1" aria-label="Alerta de stock"></i>@endif
                                            {{ $item->stock }}
                                        </span>
                                    </td>
                                    @if ($canValueStock)
                                        <td class="text-nowrap">{{ $item->unit_cost === null ? '—' : 'S/ '.number_format($item->unit_cost, 2) }}</td>
                                        <td class="text-nowrap">{{ $item->inventory_value === null ? '—' : 'S/ '.number_format($item->inventory_value, 2) }}</td>
                                    @endif
                                    <td><span class="badge {{ $item->active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $item->active ? 'Activo' : 'Inactivo' }}</span></td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            @if ($actor->hasPermission('logistics.edit'))
                                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#medication{{ $item->id }}"><i class="fa-solid fa-pen me-1" aria-hidden="true"></i>Editar</button>
                                            @endif
                                            @if ($item->active && ($actor->hasPermission('logistics.movement.entry') || ($item->inventory_type !== 'first_aid' && $actor->hasPermission('logistics.movement.exit'))))
                                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#movement{{ $item->id }}"><i class="fa-solid fa-right-left me-1" aria-hidden="true"></i>Movimiento</button>
                                            @endif
                                            @if ($actor->hasPermission('logistics.status'))
                                                @php($action = $item->active ? 'Desactivar' : 'Activar')
                                                <form method="POST" action="{{ route('logistics.status', [$site, $item->id]) }}" data-confirm-action="¿{{ $action }} este medicamento?" data-confirm-label="{{ $action }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="active" value="{{ $item->active ? '0' : '1' }}">
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-power-off me-1" aria-hidden="true"></i>{{ $action }}</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="{{ $canValueStock ? 8 : 6 }}" class="text-center text-body-secondary py-4">{{ $search !== '' ? 'No se encontraron medicamentos con ese nombre.' : 'Esta sede todavía no tiene medicamentos registrados.' }}</td></tr>
                            @endforelse
                        </tbody>
                    @elseif ($tab === 'movimientos')
                        <thead class="table-light"><tr><th>Fecha</th><th>Medicamento</th><th>Tipo</th><th>Cantidad</th><th>Saldo</th><th>Motivo</th><th>Responsable</th></tr></thead>
                        <tbody>
                            @forelse ($rows as $item)
                                <tr><td>{{ $item->occurred_on }}</td><th scope="row">{{ $item->description }}</th>
                                    <td><span class="badge {{ $item->type === 'entrada' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ ucfirst($item->type) }}</span></td>
                                    <td>{{ $item->quantity }}</td><td>{{ $item->stock_after }}</td><td>{{ $item->reason }}</td><td>{{ $item->responsible }}</td></tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-body-secondary py-4">No hay movimientos registrados.</td></tr>
                            @endforelse
                        </tbody>
                    @else
                        <thead class="table-light"><tr><th>Solicitud</th><th>Registro</th><th>Medicamentos</th><th>Estado</th><th>Recepción</th><th>Responsable</th><th>Opciones</th></tr></thead>
                        <tbody>
                            @forelse ($rows as $item)
                                @php($receiptTarget = in_array($item->status, ['dispatched', 'received'], true) ? $item->dispatched_units : $item->requested_units)
                                <tr>
                                    <th scope="row">{{ sprintf('SOL-%06d', $item->id) }}</th>
                                    <td>{{ $item->created_at }}</td><td>{{ $item->item_count }}</td>
                                    <td>@if($item->status === 'draft')<span class="badge text-bg-secondary">Borrador</span>@elseif($item->status === 'received')<span class="badge text-bg-success">Recibida</span>@elseif($item->status === 'dispatched')<span class="badge text-bg-info">Despachada</span>@elseif($item->status === 'processing')<span class="badge text-bg-warning">En atención</span>@else<span class="badge text-bg-primary">Enviada</span>@endif</td>
                                    <td>
                                        @if ($item->received_units >= $receiptTarget && $receiptTarget > 0)
                                            <span class="badge text-bg-success">Recibida</span>
                                        @elseif ($item->received_units > 0)
                                            <span class="badge text-bg-warning">Parcial</span>
                                        @else
                                            <span class="badge text-bg-light border">Pendiente</span>
                                        @endif
                                        <small class="d-block mt-1">{{ $item->received_units }} / {{ $receiptTarget }} unidades</small>
                                    </td>
                                    <td>{{ $item->responsible }}</td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-2">
                                        @if($item->status === 'draft' && $actor->hasPermission('logistics.request'))
                                            <a class="btn btn-sm btn-outline-primary" href="{{ route('logistics.index', ['site' => $site->id, 'tab' => 'solicitudes', 'mode' => 'edit', 'request' => $item->id]) }}"><i class="fa-solid fa-pen me-1"></i>Editar</a>
                                            <form method="POST" action="{{ route('logistics.request.submit', [$site, $item->id]) }}" data-confirm-action="¿Enviar esta solicitud? Después de enviarla ya no podrá editarse y quedará disponible para el Almacén de despacho." data-confirm-label="Enviar solicitud">@csrf @method('PATCH')<button class="btn btn-sm btn-primary"><i class="fa-solid fa-paper-plane me-1"></i>Enviar solicitud</button></form>
                                        @endif
                                        @if(in_array($item->status, ['dispatched', 'received'], true) && $actor->hasPermission('logistics.receipt'))<a class="btn btn-sm btn-primary text-nowrap" href="{{ route('logistics.receipt', [$site, $item->id]) }}">
                                            <i class="fa-solid fa-box-open me-1" aria-hidden="true"></i>{{ $item->received_units < $receiptTarget ? 'Recepcionar' : 'Ver recepción' }}
                                        </a>@endif
                                        @if ($item->status !== 'draft' && $actor->hasPermission('logistics.export'))
                                            <a class="btn btn-sm btn-outline-primary text-nowrap" href="{{ route('logistics.request.pdf', [$site, $item->id]) }}">
                                                <i class="fa-solid fa-file-pdf me-1" aria-hidden="true"></i> Descargar PDF
                                            </a>
                                        @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-body-secondary py-4">Todavía no hay solicitudes registradas.</td></tr>
                            @endforelse
                        </tbody>
                    @endif
                </table>
            </div>
        </div>
        {{ $rows->links('pagination::bootstrap-5') }}
        @endif
        @if ($tab === 'inventario' || ($tab === 'botiquines' && $botiquinView === 'productos'))
            @if ($actor->hasPermission('logistics.create'))
                @include('logistics.medication-modal', ['item' => null])
            @endif
            @foreach ($rows as $item)
                @if ($actor->hasPermission('logistics.edit'))
                    @include('logistics.medication-modal')
                @endif
                @if ($item->active && ($actor->hasPermission('logistics.movement.entry') || ($item->inventory_type !== 'first_aid' && $actor->hasPermission('logistics.movement.exit'))))
                    @include('logistics.movement-modal')
                @endif
            @endforeach
        @endif
    @endif
</div>
@if($site && $tab === 'inventario' && $actor->hasPermission('logistics.create'))<div class="modal fade" id="medicationImport" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="POST" enctype="multipart/form-data" action="{{ route('logistics.medications.import',$site) }}">@csrf<div class="modal-header"><h2 class="modal-title h5">Importar medicamentos</h2><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input class="form-control" type="file" name="file" accept=".xlsx,.xls" required></div><div class="modal-footer"><button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Importar</button></div></form></div></div>@endif
@endsection
