@extends('layouts.app')

@section('content')
<div class="container">
    <header class="configuration-header mb-4">
        <div class="configuration-heading">
            <a href="{{ route('logistics.index', ['site' => $site->id, 'tab' => 'recepcion']) }}" class="configuration-back">
                <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i> Recepción
            </a>
            <h1 class="mb-1">Recepción de {{ sprintf('SOL-%06d', $header->id) }}</h1>
            <p class="mb-0">{{ $site->name }} · Solicitado por {{ $header->responsible }}</p>
        </div>
    </header>
    @include('access.feedback')
    @php($canReceive = auth()->user()->hasPermission('logistics.receipt') && $header->received_units < $header->dispatched_units)
    <form class="card border-0 shadow-sm mb-4" method="POST" enctype="multipart/form-data"
        action="{{ route('logistics.receipt.store', [$site, $header->id]) }}"
        x-data="{ submitting: false }" @submit="if (submitting) { $event.preventDefault() } else { submitting = true }">
        @csrf
        <div class="card-body">
            <h2 class="h5">Medicamentos solicitados</h2>
            @if ($header->notes)
                <p class="small mb-2 text-break"><strong>Observaciones</strong> {{ $header->notes }}</p>
            @endif
            @if ($canReceive)
                <p class="text-body-secondary mb-0">La cantidad pendiente viene precargada. Cambia el valor si recibiste menos o ingresa 0 si no llegó ese medicamento.</p>
            @elseif ($header->received_units >= $header->dispatched_units)
                <p class="mb-0"><span class="badge text-bg-success">Recepción completa</span></p>
            @endif
        </div>
        <div class="table-responsive" tabindex="0" aria-label="Cantidades por medicamento">
            <table class="table align-middle mb-0">
                <thead class="table-light"><tr><th>Medicamento</th><th>Solicitado</th><th>Despachado</th><th>Ya recibido</th><th>Pendiente</th>@if($canReceive)<th>Recibido hoy</th>@endif</tr></thead>
                <tbody>
                    @foreach ($items as $item)
                        @php($dispatched = $item->dispatched_quantity ?? $item->quantity)
                        @php($pending = $dispatched - $item->received_quantity)
                        <tr>
                            <th scope="row">{{ $item->description }}<small class="d-block fw-normal text-body-secondary">{{ $item->presentation }}</small></th>
                            <td>{{ $item->quantity }}</td><td>{{ $dispatched }}@if($item->dispatch_reason)<small class="d-block text-body-secondary">{{ $item->dispatch_reason }}</small>@endif</td><td>{{ $item->received_quantity }}</td><td>{{ $pending }}</td>
                            @if ($canReceive)
                                <td>
                                    @if ($pending > 0)
                                        <input type="number" class="form-control @error('quantities.'.$item->id) is-invalid @enderror" style="min-width: 5rem"
                                            name="quantities[{{ $item->id }}]" min="0" max="{{ $pending }}" required
                                            value="{{ old('quantities.'.$item->id, $pending) }}" aria-label="Cantidad recibida de {{ $item->description }}">
                                    @else
                                        <span class="text-body-secondary">—</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($canReceive)
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="received-on">Fecha de recepción</label>
                        <input class="form-control" type="date" id="received-on" name="received_on" required
                            max="{{ today('America/Lima')->toDateString() }}" value="{{ old('received_on', today('America/Lima')->toDateString()) }}">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold" for="receipt-evidence">Foto del cargo (opcional)</label>
                        <input class="form-control @error('evidence') is-invalid @enderror" type="file" id="receipt-evidence" name="evidence" accept="image/png,image/jpeg,image/webp">
                        <div class="form-text">PNG, JPG o WebP. Hasta 8 MB.</div>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" :disabled="submitting"><i class="fa-solid fa-box-open me-1" aria-hidden="true"></i> Registrar recepción</button>
            </div>
        @endif
    </form>
    <section class="card border-0 shadow-sm">
        <div class="card-body">
            <h2 class="h5">Recepciones registradas</h2>
            <ul class="list-group list-group-flush">
                @forelse ($receipts as $receipt)
                    <li class="list-group-item px-0 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <span>{{ $receipt->received_on }} · {{ $receipt->units }} unidades · {{ $receipt->responsible }}</span>
                        @if ($receipt->evidence_path)
                            <a class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener" href="{{ route('logistics.receipt.evidence', [$site, $header->id, $receipt->id]) }}">
                                <i class="fa-solid fa-image me-1" aria-hidden="true"></i> Ver foto del cargo
                            </a>
                        @endif
                    </li>
                @empty
                    <li class="list-group-item px-0 text-body-secondary">Esta solicitud todavía no tiene recepciones.</li>
                @endforelse
            </ul>
        </div>
    </section>
</div>
@endsection
