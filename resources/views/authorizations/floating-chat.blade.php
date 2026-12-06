<div class="authorization-chat" x-data="{
    panel: false, conversations: [], selected: null, messages: [], text: '', canSend: false,
    loading: false, sending: false, failed: '', listTimer: null, chatTimer: null,
    listEndpoint: @js(route('authorizations.conversations', [], false)),
    get totalUnread() { return this.conversations.reduce((total, item) => total + Number(item.unread || 0), 0) },
    get current() { return this.conversations.find(item => item.id === this.selected) },
    async loadConversations() {
        try {
            const response = await fetch(this.listEndpoint, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('No se pudieron cargar las conversaciones.');
            const data = await response.json();
            this.conversations = data.conversations;
            if (this.selected && !this.current) this.closeConversation();
            this.failed = '';
        } catch (error) { this.failed = error.message; }
    },
    async openConversation(item) {
        this.selected = item.id; this.messages = [];
        await this.loadMessages(true);
        clearInterval(this.chatTimer);
        this.chatTimer = setInterval(() => this.loadMessages(true), 8000);
    },
    closeConversation() { this.selected = null; this.messages = []; clearInterval(this.chatTimer); },
    async loadMessages(read = false) {
        if (!this.current) return;
        this.loading = !this.messages.length;
        try {
            const response = await fetch(this.current.messages_url + (read ? '?read=1' : ''), { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('No se pudo actualizar la conversación.');
            const data = await response.json();
            this.messages = data.messages; this.canSend = data.can_send; this.current.unread = data.unread; this.failed = '';
            this.$nextTick(() => { const box = this.$refs.messages; if (box) box.scrollTop = box.scrollHeight; });
        } catch (error) { this.failed = error.message; }
        finally { this.loading = false; }
    },
    async send() {
        const message = this.text.trim();
        if (!message || this.sending || !this.current) return;
        this.sending = true;
        try {
            const response = await fetch(this.current.messages_url, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                body: JSON.stringify({ message })
            });
            if (!response.ok) throw new Error(response.status === 409 ? 'La conversación está cerrada.' : 'No se pudo enviar el mensaje.');
            this.text = ''; await this.loadMessages(true);
        } catch (error) { this.failed = error.message; }
        finally { this.sending = false; }
    }
}" x-init="loadConversations(); listTimer = setInterval(() => loadConversations(), 15000)" x-on:destroy="clearInterval(listTimer); clearInterval(chatTimer)">
    <section class="authorization-chat-panel card" x-show="panel" x-cloak aria-label="Seguimiento de autorizaciones">
        <header class="card-header d-flex align-items-center gap-2 py-2">
            <button type="button" class="btn btn-sm btn-link px-0" x-show="selected" @click="closeConversation()" aria-label="Volver"><i class="fa-solid fa-arrow-left"></i></button>
            <strong x-text="current ? current.reference : 'Seguimiento de autorizaciones'">Seguimiento de autorizaciones</strong>
            <button type="button" class="btn-close ms-auto" @click="panel = false; closeConversation()" aria-label="Cerrar"></button>
        </header>
        <div class="authorization-chat-body card-body p-0">
            <div x-show="!selected">
                <p class="small text-danger p-3 mb-0" x-show="failed" x-text="failed"></p>
                <p class="small text-body-secondary text-center p-4 mb-0" x-show="!conversations.length && !failed">No tienes conversaciones de seguimiento.</p>
                <div class="list-group list-group-flush">
                    <template x-for="item in conversations" :key="item.id">
                        <button type="button" class="list-group-item list-group-item-action d-flex align-items-center gap-2 py-3" @click="openConversation(item)">
                            <span class="authorization-chat-reference"><i class="fa-solid" :class="item.reference.startsWith('OA') ? 'fa-file-medical' : 'fa-capsules'"></i></span>
                            <span class="min-w-0 text-start flex-grow-1">
                                <strong class="d-block" x-text="item.reference + ' · ' + item.action"></strong>
                                <small class="text-body-secondary d-block text-truncate" x-text="item.requester"></small>
                                <span class="badge mt-1" :class="item.status === 'approved' ? 'text-bg-info' : 'text-bg-warning'" x-text="item.status_label"></span>
                            </span>
                            <span class="badge rounded-pill text-bg-danger" x-show="item.unread" x-text="item.unread"></span>
                        </button>
                    </template>
                </div>
            </div>
            <div class="h-100 d-flex flex-column" x-show="selected">
                <div x-ref="messages" class="authorization-chat-messages d-grid gap-2 p-3" aria-live="polite">
                    <p class="small text-body-secondary text-center my-3" x-show="loading">Cargando…</p>
                    <p class="small text-body-secondary text-center my-3" x-show="!loading && !messages.length">Aún no hay mensajes.</p>
                    <template x-for="item in messages" :key="item.id">
                        <div class="authorization-chat-message rounded p-2 small" :class="item.mine ? 'is-mine bg-primary text-white ms-5' : 'bg-body-tertiary me-5'">
                            <div class="fw-semibold" x-text="item.author"></div><div class="text-break" style="white-space:pre-wrap" x-text="item.message"></div>
                            <div class="opacity-75 mt-1" style="font-size:.72rem"><span x-text="item.time"></span><span x-show="item.mine" x-text="item.read ? ' · Leído' : ' · Enviado'"></span></div>
                        </div>
                    </template>
                </div>
                <div class="border-top p-2 mt-auto">
                    <p class="small text-danger mb-2" x-show="failed" x-text="failed"></p>
                    <form class="d-flex gap-2" x-show="canSend" @submit.prevent="send()">
                        <input class="form-control form-control-sm" type="text" maxlength="1000" x-model="text" placeholder="Escribe un mensaje" aria-label="Mensaje" required>
                        <button class="btn btn-sm btn-primary" type="submit" :disabled="sending || !text.trim()"><i class="fa-solid fa-paper-plane"></i></button>
                    </form>
                    <p class="small text-body-secondary mb-0" x-show="!canSend">Conversación cerrada.</p><small class="text-body-secondary d-block mt-1">No compartas el código por el chat.</small>
                </div>
            </div>
        </div>
    </section>
    <button type="button" class="authorization-chat-launcher btn btn-primary rounded-circle shadow" @click="panel = !panel; if (panel) loadConversations(); else closeConversation()"
        :aria-expanded="panel.toString()" aria-label="Abrir seguimiento de autorizaciones" title="Seguimiento de autorizaciones">
        <i class="fa-solid" :class="panel ? 'fa-xmark' : 'fa-comments'"></i>
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger" x-show="totalUnread" x-text="totalUnread"></span>
    </button>
</div>
