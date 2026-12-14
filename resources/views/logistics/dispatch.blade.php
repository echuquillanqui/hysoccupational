@extends('layouts.app')
@section('content')
<div class="container-fluid py-3">
    <header class="configuration-header mb-3"><div class="configuration-heading"><a class="configuration-back" href="{{ route('logistics.index') }}"><i class="fa-solid fa-arrow-left me-1"></i>Logística</a><h1 class="mb-1">Almacén de despacho</h1><p class="mb-0">Solicitudes enviadas por las sedes, atención y confirmación de despacho.</p></div></header>
    @include('access.feedback')
    @include('shared.date-filter', [
        'url' => route('logistics.dispatch.index'), 'label' => 'Fecha de envío',
        'searchField' => ['label' => 'Buscar solicitud', 'value' => $search, 'max' => 120, 'placeholder' => 'Código, sede, empresa o solicitante'],
        'extraFields' => [
            ['id' => 'dispatch-site', 'name' => 'site_id', 'label' => 'Sede', 'value' => (string)($siteId ?? ''), 'searchable' => true, 'options' => ['' => 'Todas las sedes'] + $sites->mapWithKeys(fn($site) => [$site->id => $site->company->legal_name.' · '.$site->name])->all()],
            ['id' => 'dispatch-status', 'name' => 'status', 'label' => 'Estado', 'value' => $status, 'options' => ['sent' => 'Enviadas', 'processing' => 'En atención', 'dispatched' => 'Despachadas', 'received' => 'Recibidas', 'all' => 'Todos los estados']],
        ],
    ])
    <section class="card border-0 shadow-sm"><div class="card-body border-bottom d-flex flex-wrap justify-content-between gap-2"><div><h2 class="h5 mb-1">Solicitudes para despacho</h2><p class="small text-body-secondary mb-0">Cada pedido conserva la sede, el solicitante y el responsable de su atención.</p></div><span class="badge text-bg-primary align-self-start">{{ $rows->total() }} solicitudes</span></div>
        <div class="accordion accordion-flush" id="dispatchRequests">
            @forelse($rows as $row)
                @php($labels=['sent'=>['Enviada','text-bg-primary'],'processing'=>['En atención','text-bg-warning'],'dispatched'=>['Despachada','text-bg-info'],'received'=>['Recibida','text-bg-success']])
                <article class="accordion-item"><h3 class="accordion-header"><button class="accordion-button {{ $loop->first ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#dispatch-{{ $row->id }}"><span class="d-flex flex-wrap align-items-center gap-3 w-100 pe-3"><strong>{{ sprintf('SOL-%06d',$row->id) }}</strong><span>{{ $row->company_name }} · {{ $row->site_name }}</span><span class="badge {{ $labels[$row->status][1] }}">{{ $labels[$row->status][0] }}</span><span class="ms-auto">{{ $row->item_count }} productos · {{ $row->requested_units }} unidades</span></span></button></h3>
                    <div id="dispatch-{{ $row->id }}" class="accordion-collapse collapse {{ $loop->first ? 'show' : '' }}" data-bs-parent="#dispatchRequests"><div class="accordion-body p-0"><div class="p-3 border-bottom small"><strong>Solicitante:</strong> {{ $row->requester }} · <strong>Enviada:</strong> {{ $row->submitted_at }}@if($row->attendant) · <strong>Atendida por:</strong> {{ $row->attendant }}@endif @if($row->dispatcher) · <strong>Despachada por:</strong> {{ $row->dispatcher }}@endif @if($row->notes)<div class="mt-1"><strong>Observaciones:</strong> {{ $row->notes }}</div>@endif</div>
                        @php($canComplete = $row->status==='processing' && (int)$row->attended_by === auth()->id())
                        <div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead class="table-light"><tr><th>Código</th><th>Medicamento</th><th>Presentación</th><th class="text-end">Solicitado</th><th style="min-width:9rem">Despachado</th><th style="min-width:18rem">Motivo de diferencia</th></tr></thead><tbody>@foreach($items->get($row->id,collect()) as $item)<tr><td>{{ $item->code }}</td><th>{{ $item->description }}</th><td>{{ $item->presentation }}</td><td class="text-end">{{ $item->quantity }}</td><td>@if($canComplete)<input form="dispatch-form-{{ $row->id }}" class="form-control form-control-sm @error('dispatch_quantities.'.$item->id) is-invalid @enderror" type="number" min="0" max="{{ $item->quantity }}" required name="dispatch_quantities[{{ $item->id }}]" value="{{ old('dispatch_quantities.'.$item->id, $item->quantity) }}" aria-label="Cantidad despachada de {{ $item->description }}">@else{{ $item->dispatched_quantity ?? '—' }}@endif</td><td>@if($canComplete)<input form="dispatch-form-{{ $row->id }}" class="form-control form-control-sm @error('dispatch_reasons.'.$item->id) is-invalid @enderror" maxlength="500" name="dispatch_reasons[{{ $item->id }}]" value="{{ old('dispatch_reasons.'.$item->id, $item->dispatch_reason) }}" placeholder="Obligatorio si despachas menos">@else{{ $item->dispatch_reason ?: '—' }}@endif</td></tr>@endforeach</tbody></table></div>
                        @if($errors->has('dispatch_quantities') || $errors->has('dispatch_quantities.*') || $errors->has('dispatch_reasons.*'))<div class="alert alert-danger m-3 mb-0">{{ $errors->first() }}</div>@endif
                        <div class="p-3 d-flex flex-wrap justify-content-end gap-2"><a class="btn btn-outline-danger" href="{{ route('logistics.request.pdf', [$row->site_id,$row->id]) }}"><i class="fa-solid fa-file-pdf me-1"></i>Pedido completo PDF</a>
                            @if($row->status==='sent')<form method="POST" action="{{ route('logistics.dispatch.start',[$row->site_id,$row->id]) }}" data-confirm-action="¿Tomar esta solicitud para atenderla?" data-confirm-label="Atender">@csrf @method('PATCH')<button class="btn btn-primary"><i class="fa-solid fa-hand me-1"></i>Atender solicitud</button></form>@endif
                            @if($canComplete)<form id="dispatch-form-{{ $row->id }}" method="POST" action="{{ route('logistics.dispatch.complete',[$row->site_id,$row->id]) }}" data-confirm-action="¿Confirmar estas cantidades? Después quedarán disponibles para recepción en la sede." data-confirm-label="Confirmar despacho">@csrf @method('PATCH')<button class="btn btn-success"><i class="fa-solid fa-truck-fast me-1"></i>Confirmar cantidades y despachar</button></form>@endif
                        </div>
                    </div></div>
                </article>
            @empty<div class="text-center text-body-secondary p-5">No hay solicitudes para los filtros seleccionados.</div>@endforelse
        </div>
    </section><div class="mt-3">{{ $rows->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
