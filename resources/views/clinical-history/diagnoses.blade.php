<div x-data="{
    diagnoses: @js($diagnoses),
    query: '',
    results: [],
    searched: false,
    loading: false,
    error: '',
    endpoint: @js(route('clinical-history.cie10', [], false)),
    async lookup() {
        const term = this.query.trim();
        this.results = [];
        this.searched = false;
        this.error = '';
        this.loading = term.length >= 2;
        if (!this.loading) return;
        try {
            const response = await fetch(this.endpoint + '?' + new URLSearchParams({ q: term }), { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('No se pudo consultar el catálogo CIE-10.');
            const rows = await response.json();
            if (this.query.trim() !== term) return;
            this.results = rows;
            this.searched = true;
        } catch (error) {
            if (this.query.trim() === term) this.error = error.message;
        } finally {
            if (this.query.trim() === term) this.loading = false;
        }
    },
    selected(id) { return this.diagnoses.some(item => Number(item.cie10_code_id) === Number(id)); },
    add(row) {
        if (this.selected(row.id) || this.diagnoses.length >= 25) return;
        this.diagnoses.push({ cie10_code_id: row.id, code: row.code, description: row.description, treatment: '' });
    }
}">
    <h2 class="h5 mb-3">Diagnóstico CIE-10 y tratamiento</h2>
    <input type="hidden" name="diagnoses_present" value="1">
    <label class="form-label" for="cie10-search">Buscar por código o descripción</label>
    <input class="form-control" id="cie10-search" type="search" maxlength="100" autocomplete="off"
        placeholder="Escribe al menos 2 caracteres" x-model="query" @input.debounce.250ms="lookup()" @keydown.enter.prevent="lookup()">
    <div class="mt-2" aria-live="polite" x-cloak>
        <p class="small text-body-secondary mb-1" x-show="loading">Buscando diagnósticos…</p>
        <p class="small text-danger mb-1" x-show="error" x-text="error"></p>
        <p class="small text-body-secondary mb-1" x-show="searched && !results.length">No se encontraron diagnósticos.</p>
        <div class="list-group overflow-auto" style="max-height: 14rem" x-show="results.length">
            <template x-for="row in results" :key="row.id">
                <button class="list-group-item list-group-item-action d-flex gap-2" type="button"
                    @click="add(row)" :disabled="selected(row.id) || diagnoses.length >= 25">
                    <strong x-text="row.code"></strong><span x-text="row.description"></span>
                </button>
            </template>
        </div>
    </div>
    <div class="d-grid gap-2 mt-3" x-cloak>
        <template x-for="(diagnosis, index) in diagnoses" :key="diagnosis.cie10_code_id">
            <div class="border rounded p-2">
                <input type="hidden" :name="'diagnoses[' + index + '][cie10_code_id]'" :value="diagnosis.cie10_code_id">
                <div class="d-flex gap-2 justify-content-between align-items-start mb-2">
                    <strong class="badge text-bg-primary" x-text="'CIE-10 ' + diagnosis.code"></strong>
                    <button class="btn btn-sm btn-outline-danger" type="button" @click="diagnoses.splice(index, 1)" aria-label="Quitar diagnóstico">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
                <label class="form-label" :for="'clinical-description-' + diagnosis.cie10_code_id">Descripción del diagnóstico</label>
                <textarea class="form-control mb-2" :id="'clinical-description-' + diagnosis.cie10_code_id"
                    :name="'diagnoses[' + index + '][clinical_description]'" required maxlength="2000" rows="2" x-model="diagnosis.description"></textarea>
                <label class="form-label" :for="'treatment-' + diagnosis.cie10_code_id">Tratamiento asociado</label>
                <textarea class="form-control" :id="'treatment-' + diagnosis.cie10_code_id"
                    :name="'diagnoses[' + index + '][treatment]'" maxlength="5000" rows="2" required x-model="diagnosis.treatment"></textarea>
            </div>
        </template>
    </div>
    @if ($entry?->diagnosis || $entry?->treatment)
        <div class="small text-body-secondary border-top pt-2 mt-3">
            <strong>Registro anterior</strong>
            <p class="mb-1 text-break">{{ $entry->diagnosis }}</p><p class="mb-0 text-break">{{ $entry->treatment }}</p>
        </div>
    @endif
</div>
