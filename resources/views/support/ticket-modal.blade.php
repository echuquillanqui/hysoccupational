<div class="modal fade" id="support-ticket-{{ $ticket->id }}" tabindex="-1" aria-labelledby="support-ticket-title-{{ $ticket->id }}" @if((int) request('ticket') === $ticket->id) data-show-modal @endif>
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header"><div><h2 class="modal-title h5" id="support-ticket-title-{{ $ticket->id }}">ST-{{ str_pad($ticket->id,6,'0',STR_PAD_LEFT) }} · {{ $ticket->subject }}</h2><p class="small text-body-secondary mb-0">{{ $ticket->company->legal_name }} · {{ $ticket->creator?->name }}</p></div><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <div class="modal-body">
            <div class="d-grid gap-2 mb-3">
                @foreach($ticket->messages as $message)
                    <article class="border rounded p-3 {{ $message->user_id===auth()->id()?'ms-4':'me-4' }}"><div class="d-flex justify-content-between gap-2"><strong>{{ $message->author->name }}</strong><time class="small text-body-secondary">{{ $message->created_at->setTimezone('America/Lima')->format('d/m/Y H:i') }}</time></div><div class="text-break mt-1" style="white-space:pre-wrap">{{ $message->message }}</div></article>
                @endforeach
            </div>
            @if(!in_array($ticket->status,['resolved','closed','cancelled'],true))
                <form method="POST" action="{{ route('support.messages.store',$ticket) }}">@csrf<label class="form-label" for="ticket-message-{{ $ticket->id }}">Responder</label><textarea class="form-control mb-2" id="ticket-message-{{ $ticket->id }}" name="message" rows="3" maxlength="5000" required></textarea><button class="btn btn-primary" type="submit"><i class="fa-solid fa-paper-plane me-1"></i>Enviar respuesta</button></form>
            @else
                <p class="alert alert-secondary mb-0">Este ticket está finalizado y su conversación es de solo lectura.</p>
            @endif
        </div>
    </div></div>
</div>
