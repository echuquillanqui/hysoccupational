@extends('layouts.app')

@section('content')
<div class="container">
    <header class="configuration-header mb-4">
        <div class="configuration-heading"><h1 class="mb-1">Autorizaciones</h1><p class="mb-0">{{ $site->name }} · Solicitudes de anulación y reversión</p></div>
    </header>
    @include('access.feedback')
    @if (session('authorization_code'))
        <div class="alert alert-warning border-warning" role="alert">
            <strong>Código para la solicitud #{{ session('authorization_id') }}:</strong>
            <span class="font-monospace fs-4 ms-2">{{ session('authorization_code') }}</span>
            <p class="mb-0 mt-1">Se muestra una sola vez, vence en 5 minutos y debe comunicarse al solicitante por un canal seguro.</p>
        </div>
    @endif
    <section class="configuration-directory mb-3">
        <div class="configuration-directory-header"><h2 class="h5 mb-0">{{ $canApprove ? 'Solicitudes de la sede' : 'Mis solicitudes' }}</h2><span class="configuration-count">{{ $requests->total() }}</span></div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Solicitud</th><th>Acción</th><th>Solicitante</th><th>Motivo</th><th>Estado del proceso</th><th>Autorización y ejecución</th><th>Opciones</th></tr></thead>
                <tbody>
                @forelse ($requests as $authorization)
                    @php
                        $reference = $authorization->type === \App\Models\ActionAuthorization::ORDER_CANCEL
                            ? sprintf('OA-%06d', $authorization->attention_order_id)
                            : sprintf('RM-%06d', $authorization->prescription_id);
                        $executedLabel = $authorization->type === \App\Models\ActionAuthorization::ORDER_CANCEL ? 'Orden anulada' : 'Entrega revertida';
                        $labels = ['pending' => ['Pendiente de aprobación','warning'], 'approved' => ['Código emitido','info'], 'executed' => [$executedLabel,'success'], 'rejected' => ['Solicitud rechazada','danger'], 'expired' => ['Código vencido','secondary']];
                        [$statusLabel, $statusColor] = $labels[$authorization->status] ?? [$authorization->status, 'secondary'];
                    @endphp
                    <tr>
                        <th>#{{ $authorization->id }}<small class="d-block fw-normal">{{ $reference }}</small></th>
                        <td>{{ $authorization->type === \App\Models\ActionAuthorization::ORDER_CANCEL ? 'Anular orden' : 'Revertir entrega' }}</td>
                        <td>{{ $authorization->requester->name }}</td>
                        <td class="text-break" style="min-width:16rem">{{ $authorization->reason }}</td>
                        <td><span class="badge text-bg-{{ $statusColor }}">{{ $statusLabel }}</span>
                            @if ($authorization->status === 'executed' && $authorization->executed_at)
                                <small class="d-block mt-1">{{ $authorization->executed_at->setTimezone('America/Lima')->format('d/m/Y H:i') }}</small>
                            @endif
                        </td>
                        <td style="min-width:14rem">
                            @if ($authorization->approver)
                                <span class="d-block"><strong>Autorizó:</strong> {{ $authorization->approver->name }}</span>
                                @if ($authorization->approved_at)<small class="text-body-secondary">{{ $authorization->approved_at->setTimezone('America/Lima')->format('d/m/Y H:i') }}</small>@endif
                            @else
                                <span class="text-body-secondary">Sin autorización</span>
                            @endif
                            @if ($authorization->executor)
                                <span class="d-block mt-1"><strong>Ejecutó:</strong> {{ $authorization->executor->name }}</span>
                            @endif
                            @if ($authorization->rejection_reason)
                                <small class="d-block text-danger mt-1"><strong>Rechazo:</strong> {{ $authorization->rejection_reason }}</small>
                            @endif
                        </td>
                        <td style="min-width:16rem">
                            @if ($canApprove && $authorization->status === 'pending' && $authorization->requested_by !== auth()->id())
                                <form method="POST" action="{{ route('authorizations.approve', $authorization) }}" class="d-inline">@csrf
                                    <button class="btn btn-sm btn-success" type="submit">Aprobar y generar código</button></form>
                                <form method="POST" action="{{ route('authorizations.reject', $authorization) }}" class="mt-2">@csrf
                                    <div class="input-group input-group-sm"><input class="form-control" name="rejection_reason" minlength="10" maxlength="500" placeholder="Motivo del rechazo" required>
                                        <button class="btn btn-outline-danger" type="submit">Rechazar</button></div>
                                </form>
                            @elseif ($authorization->requested_by === auth()->id() && $authorization->status === 'approved')
                                <form method="POST" action="{{ route('authorizations.execute', $authorization) }}">@csrf
                                    <label class="form-label small" for="code-{{ $authorization->id }}">Código del supervisor</label>
                                    <div class="input-group input-group-sm"><input class="form-control font-monospace" id="code-{{ $authorization->id }}" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required>
                                        <button class="btn btn-danger" type="submit">Ejecutar</button></div>
                                    <small>{{ 3 - $authorization->failed_attempts }} intentos disponibles</small>
                                </form>
                            @else
                                <span class="text-body-secondary">—</span>
                            @endif
                            <button type="button" class="btn btn-sm btn-outline-primary mt-2" data-bs-toggle="modal"
                                data-bs-target="#authorization-chat-history-{{ $authorization->id }}">
                                <i class="fa-solid fa-clock-rotate-left me-1" aria-hidden="true"></i>Historial del chat
                                <span class="badge text-bg-secondary ms-1">{{ $authorization->messages->count() }}</span>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="configuration-empty">No hay solicitudes registradas.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
    @foreach ($requests as $authorization)
        @include('authorizations.chat-history-modal', ['authorization' => $authorization])
    @endforeach
    {{ $requests->links('pagination::bootstrap-5') }}
</div>
@endsection
