<div class="mt-2" x-data="{
    open: false,
    messages: [],
    unread: 0,
    canSend: @js(in_array($authorization->status, ['pending', 'approved'], true)),
    text: '',
    loading: false,
    sending: false,
    failed: '',
    timer: null,
    endpoint: @js(route('authorizations.messages.index', $authorization, false)),
    async load(read = false) {
        try {
            const response = await fetch(this.endpoint + (read ? '?read=1' : ''), { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('No se pudo actualizar el chat.');
            const data = await response.json();
            this.messages = data.messages;
            this.unread = data.unread;
            this.canSend = data.can_send;
            this.failed = '';
            if (read) this.$nextTick(() => { const box = this.$refs.messages; if (box) box.scrollTop = box.scrollHeight; });
        } catch (error) { this.failed = error.message; }
    },
    async send() {
        const message = this.text.trim();
        if (!message || this.sending) return;
        this.sending = true;
        this.failed = '';
        try {
            const response = await fetch(this.endpoint, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                body: JSON.stringify({ message })
            });
            if (!response.ok) throw new Error(response.status === 409 ? 'La conversación ya está cerrada.' : 'No se pudo enviar el mensaje.');
            this.text = '';
            await this.load(true);
        } catch (error) { this.failed = error.message; }
        finally { this.sending = false; }
    }
}" x-init="load(false); timer = setInterval(() => { if (open) load(true) }, 8000)" x-on:destroy="clearInterval(timer)">
    <button type="button" class="btn btn-sm btn-outline-primary position-relative" @click="open = !open; if (open) load(true)">
        <i class="fa-solid fa-comments me-1" aria-hidden="true"></i>Seguimiento
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger" x-show="unread" x-text="unread"></span>
    </button>
    <div class="card mt-2" x-show="open" x-cloak style="width:min(100%, 28rem)">
        <div class="card-header py-2 d-flex justify-content-between align-items-center">
            <strong class="small">Conversación de la solicitud #{{ $authorization->id }}</strong>
            <button type="button" class="btn-close" @click="open = false" aria-label="Cerrar chat"></button>
        </div>
        <div class="card-body p-2">
            <div x-ref="messages" class="d-grid gap-2 mb-2 pe-1" style="max-height:16rem; overflow-y:auto" aria-live="polite">
                <p class="small text-body-secondary text-center my-3" x-show="!messages.length && !failed">Aún no hay mensajes.</p>
                <template x-for="item in messages" :key="item.id">
                    <div class="rounded p-2 small" :class="item.mine ? 'bg-primary text-white ms-4' : 'bg-body-tertiary me-4'">
                        <div class="fw-semibold" x-text="item.author"></div>
                        <div class="text-break" style="white-space:pre-wrap" x-text="item.message"></div>
                        <div class="opacity-75 mt-1" style="font-size:.72rem">
                            <span x-text="item.time"></span><span x-show="item.mine" x-text="item.read ? ' · Leído' : ' · Enviado'"></span>
                        </div>
                    </div>
                </template>
            </div>
            <p class="small text-danger mb-2" x-show="failed" x-text="failed"></p>
            <form class="d-flex gap-2" x-show="canSend" @submit.prevent="send()">
                <input class="form-control form-control-sm" type="text" maxlength="1000" x-model="text" placeholder="Escribe un mensaje" aria-label="Mensaje" required>
                <button class="btn btn-sm btn-primary" type="submit" :disabled="sending || !text.trim()" aria-label="Enviar mensaje">
                    <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                </button>
            </form>
            <p class="small text-body-secondary mb-0" x-show="!canSend">Conversación cerrada.</p>
            <p class="small text-body-secondary mb-0 mt-2">Por seguridad, comunica el código verbalmente; no lo escribas en el chat.</p>
        </div>
    </div>
</div>
