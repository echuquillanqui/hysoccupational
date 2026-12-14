<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
    @include('shared.date-filter', [
        'url' => route('logistics.index'), 'preserve' => ['site' => $site->id, 'tab' => 'recepcion', 'receipt_status' => $receiptStatus],
        'label' => 'Fecha de la solicitud',
    ])
    <nav class="nav nav-pills" aria-label="Estado de recepción">
        @foreach(['pending' => 'Pendientes', 'complete' => 'Completadas', 'all' => 'Todas'] as $value => $label)
            <a class="nav-link {{ $receiptStatus === $value ? 'active' : '' }}" href="{{ route('logistics.index', ['site' => $site->id, 'tab' => 'recepcion', 'receipt_status' => $value] + $dates->parameters()) }}">{{ $label }}</a>
        @endforeach
    </nav>
</div>
<section class="card border-0 shadow-sm">
    <div class="card-body border-bottom"><h2 class="h5 mb-1">Recepción de medicamentos solicitados</h2><p class="small text-body-secondary mb-0">Registra únicamente las cantidades que llegaron. Las recepciones parciales conservan el saldo pendiente y cada registro actualiza el stock de forma segura.</p></div>
    <div class="accordion accordion-flush" id="receiptRequests">
        @forelse($rows as $requestRow)
            @php($complete = $requestRow->received_units >= $requestRow->dispatched_units)
            <article class="accordion-item"><h3 class="accordion-header"><button class="accordion-button {{ $loop->first ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#receipt-request-{{ $requestRow->id }}" aria-expanded="{{ $loop->first ? 'true' : 'false' }}"><span class="d-flex flex-wrap align-items-center gap-3 w-100 pe-3"><strong>{{ sprintf('SOL-%06d', $requestRow->id) }}</strong><span>{{ $requestRow->responsible }}</span><span class="badge {{ $complete ? 'text-bg-success' : ($requestRow->received_units ? 'text-bg-warning' : 'text-bg-light border') }}">{{ $complete ? 'Completa' : ($requestRow->received_units ? 'Parcial' : 'Pendiente') }}</span><span class="ms-auto">{{ $requestRow->received_units }} / {{ $requestRow->dispatched_units }} unidades despachadas</span></span></button></h3>
                <div id="receipt-request-{{ $requestRow->id }}" class="accordion-collapse collapse {{ $loop->first ? 'show' : '' }}" data-bs-parent="#receiptRequests"><div class="accordion-body p-0"><div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead class="table-light"><tr><th>Medicamento</th><th>Presentación</th><th>Solicitado</th><th>Despachado</th><th>Recibido</th><th>Pendiente</th></tr></thead><tbody>
                    @foreach($receiptDetails->get($requestRow->id, collect()) as $detail)@php($dispatched=$detail->dispatched_quantity ?? $detail->quantity)<tr><th>{{ $detail->description }}</th><td>{{ $detail->presentation }}</td><td>{{ $detail->quantity }}</td><td>{{ $dispatched }}@if($detail->dispatch_reason)<small class="d-block text-body-secondary">{{ $detail->dispatch_reason }}</small>@endif</td><td>{{ $detail->received_quantity }}</td><td>{{ $dispatched - $detail->received_quantity }}</td></tr>@endforeach
                </tbody></table></div><div class="p-3 d-flex justify-content-end"><a class="btn {{ $complete ? 'btn-outline-primary' : 'btn-primary' }}" href="{{ route('logistics.receipt', [$site, $requestRow->id]) }}"><i class="fa-solid fa-box-open me-1"></i>{{ $complete ? 'Ver recepciones' : 'Registrar cantidades recibidas' }}</a></div></div></div>
            </article>
        @empty
            <div class="text-center text-body-secondary p-5">No existen solicitudes en este estado y período.</div>
        @endforelse
    </div>
</section>
<div class="mt-3">{{ $rows->links('pagination::bootstrap-5') }}</div>
