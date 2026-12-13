<div class="modal fade" id="authorization-chat-history-{{ $authorization->id }}" tabindex="-1"
    aria-labelledby="authorization-chat-history-title-{{ $authorization->id }}">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title h5" id="authorization-chat-history-title-{{ $authorization->id }}">Historial del chat</h2>
                    <p class="small text-body-secondary mb-0">Solicitud #{{ $authorization->id }} ·
                        {{ $authorization->type === \App\Models\ActionAuthorization::ORDER_CANCEL
                            ? sprintf('OA-%06d', $authorization->attention_order_id)
                            : sprintf('RM-%06d', $authorization->prescription_id) }}</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="d-grid gap-2">
                    @forelse ($authorization->messages as $message)
                        <article class="border rounded p-3">
                            <div class="d-flex flex-wrap justify-content-between gap-2 mb-1">
                                <strong>{{ $message->author?->name ?? 'Usuario no disponible' }}</strong>
                                <time class="small text-body-secondary" datetime="{{ $message->created_at->toIso8601String() }}">
                                    {{ $message->created_at->setTimezone('America/Lima')->format('d/m/Y H:i:s') }}
                                </time>
                            </div>
                            <div class="text-break" style="white-space:pre-wrap">{{ $message->message }}</div>
                            <small class="text-body-secondary d-block mt-2">
                                @if ($message->read_at)
                                    Leído el {{ $message->read_at->setTimezone('America/Lima')->format('d/m/Y H:i:s') }}
                                @else
                                    No leído
                                @endif
                            </small>
                        </article>
                    @empty
                        <p class="text-body-secondary text-center py-4 mb-0">Esta solicitud no tiene mensajes registrados.</p>
                    @endforelse
                </div>
            </div>
            <div class="modal-footer">
                <span class="small text-body-secondary me-auto">Registro de solo lectura para auditoría.</span>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
