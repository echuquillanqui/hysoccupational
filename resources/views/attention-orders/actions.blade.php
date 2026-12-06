<div class="d-flex flex-wrap gap-2">
    @if ($showLink ?? false)
        <a class="btn btn-sm btn-outline-primary" href="{{ route('attention-orders.show', $order->id) }}">Ver orden</a>
    @endif
    @if (auth()->user()->hasPermission('attention-orders.edit'))
        <a class="btn btn-sm btn-outline-primary" href="{{ route('attention-orders.edit', $order->id) }}">
            <i class="fa-solid fa-pen me-1" aria-hidden="true"></i>Editar
        </a>
    @endif
    @if (auth()->user()->hasPermission('attention-orders.cancel') && !($authorization ?? null))
        <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="modal" data-bs-target="#cancel-order-{{ $order->id }}">
            <i class="fa-solid fa-ban me-1" aria-hidden="true"></i>Solicitar anulación
        </button>
    @endif
</div>
@if (auth()->user()->hasPermission('attention-orders.cancel'))
    @if (($authorization ?? null)?->status === 'pending')
        <div class="mt-2"><span class="badge text-bg-warning"><i class="fa-solid fa-clock me-1"></i>Esperando aprobación del supervisor</span></div>
    @elseif (($authorization ?? null)?->status === 'approved')
        <form method="POST" action="{{ route('authorizations.execute', $authorization) }}" class="mt-2" style="max-width: 22rem">
            @csrf
            <label class="form-label small fw-semibold" for="order-code-{{ $authorization->id }}">Código de anulación</label>
            <div class="input-group input-group-sm">
                <input class="form-control font-monospace" id="order-code-{{ $authorization->id }}" name="code"
                    inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" placeholder="000000" required>
                <button class="btn btn-danger" type="submit">Anular orden</button>
            </div>
            <small class="text-body-secondary">{{ 3 - $authorization->failed_attempts }} intentos · El código vence en 5 minutos.</small>
        </form>
    @endif
    @if ($authorization ?? null)
        @include('authorizations.chat', ['authorization' => $authorization])
    @endif
    @if (!($authorization ?? null))
    <div class="modal fade" id="cancel-order-{{ $order->id }}" tabindex="-1" aria-labelledby="cancel-order-title-{{ $order->id }}">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="POST" action="{{ route('attention-orders.cancellation.request', $order->id) }}">
                @csrf
                <div class="modal-header"><h2 class="modal-title h5" id="cancel-order-title-{{ $order->id }}">Solicitar anulación {{ sprintf('OA-%06d', $order->id) }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
                <div class="modal-body">
                    <p class="small text-body-secondary">La orden no se borrará hasta que un supervisor apruebe la solicitud y autorice la operación con un código.</p>
                    <label class="form-label" for="cancel-reason-{{ $order->id }}">Motivo detallado</label>
                    <textarea class="form-control" id="cancel-reason-{{ $order->id }}" name="reason" rows="4" minlength="20" maxlength="1000" required></textarea>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button class="btn btn-danger" type="submit">Enviar al supervisor</button></div>
            </form>
        </div>
    </div>
    @endif
@endif
