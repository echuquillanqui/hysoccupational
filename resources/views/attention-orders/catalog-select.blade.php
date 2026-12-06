@php
    $selectedName = (string) old($field, $record ? $record->$field : ($patient->$field ?? ''));
    $options = collect($names)->when($selectedName !== '', fn ($items) => $items->push($selectedName))->unique()->values();
@endphp
<div class="{{ $column ?? 'col-md-6 col-xl' }}" x-data="{
    endpoint: @js(route('attention-orders.catalog.store', [], false)),
    site: @js($site->id),
    kind: @js($kind),
    open: false,
    saving: false,
    draft: '',
    error: '',
    async addOption(value = this.draft) {
        const name = String(value ?? '').trim();
        if (!name || this.saving) return;
        this.saving = true;
        this.error = '';
        try {
            const response = await fetch(this.endpoint, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) },
                body: JSON.stringify({ site_id: this.site, kind: this.kind, name })
            });
            if (!response.ok) {
                const payload = await response.json().catch(() => ({}));
                throw new Error(payload.errors?.name?.[0] ?? payload.errors?.site_id?.[0] ?? 'No se pudo guardar la opción. Revisa la sede e inténtalo otra vez.');
            }
            const item = await response.json();
            const select = this.$refs.select;
            if (!Array.from(select.options).some(option => option.value === item.name)) {
                select.add(new Option(item.name, item.name, true, true));
            }
            Array.from(select.options).forEach(option => {
                option.selected = option.value === item.name;
            });
            Array.from(select.options).find(option => option.value === '')?.remove();
            select.dispatchEvent(new Event('change', { bubbles: true }));
            select.dispatchEvent(new CustomEvent('catalog:updated', { bubbles: true }));
            this.open = false;
            this.draft = '';
            window.toastr?.success('Opción guardada y seleccionada.');
        } catch (error) {
            this.error = error.message;
        } finally {
            this.saving = false;
        }
    }
}">
    <label class="form-label" for="order-{{ $field }}">{{ $label }}{{ ($required ?? false) ? ' *' : '' }}</label>
    <div class="input-group catalog-picker">
        <select class="form-select" id="order-{{ $field }}" name="{{ $field }}" data-catalog-picker
            @required($required ?? false) x-ref="select">
            <option value="">Seleccionar</option>
            @foreach ($options as $name)
                <option value="{{ $name }}" @selected($selectedName === $name)>{{ $name }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline-primary" type="button" aria-label="Agregar {{ mb_strtolower($label) }}"
            aria-controls="add-{{ $field }}" :aria-expanded="open.toString()" @click="open = !open; if (open) $nextTick(() => $refs.draft.focus())">
            <i class="fa-solid fa-plus" aria-hidden="true"></i>
        </button>
    </div>
    <div id="add-{{ $field }}" class="border rounded p-2 mt-2" x-show="open" x-cloak>
        <label class="form-label small" for="draft-{{ $field }}">Nombre de la nueva opción</label>
        <div class="input-group input-group-sm">
            <input id="draft-{{ $field }}" type="text" class="form-control" x-model="draft" x-ref="draft"
                maxlength="{{ $maxLength ?? 120 }}" placeholder="{{ $placeholder }}" @keydown.enter.prevent="addOption($refs.draft.value)">
            <button class="btn btn-primary" type="button" @click="addOption($refs.draft.value)" :disabled="saving">Agregar</button>
        </div>
        <p class="text-danger small mb-0 mt-1" x-show="error" x-text="error" role="alert"></p>
    </div>
</div>
