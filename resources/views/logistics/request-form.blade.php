@if ($catalog->isNotEmpty())
    <form class="card border-0 shadow-sm mb-3" method="POST" action="{{ $editingRequest ? route('logistics.request.update', [$site, $editingRequest->id]) : route('logistics.request', $site) }}"
        x-data="{
            catalog: @js($catalog->values()->all()),
            lines: @js(array_values((array) old('items', $editingRequest?->items ?? []))),
            selected: '',
            get candidates() { return this.catalog.filter(item => !this.lines.some(line => String(line.medication_id) === String(item.id))) },
            get lowStock() { return this.candidates.filter(item => Number(item.stock) <= Number(item.minimum_stock)) },
            add(id) {
                const item = this.candidates.find(item => String(item.id) === String(id));
                if (item && this.lines.length < 100) {
                    this.lines.push({ medication_id: item.id, quantity: Math.min(1000000000, Math.max(1, Number(item.minimum_stock) - Number(item.stock) + 1)) });
                    this.selected = '';
                }
            }
        }">
        @csrf
        @if($editingRequest) @method('PUT') @endif
        <div class="card-body">
            <h2 class="h5"><i class="fa-solid {{ $editingRequest ? 'fa-pen' : 'fa-file-circle-plus' }} me-2 text-primary" aria-hidden="true"></i>{{ $editingRequest ? 'Editar '.sprintf('SOL-%06d', $editingRequest->id) : 'Nueva solicitud' }}</h2>
            <p class="text-body-secondary">Agrega medicamentos y ajusta las cantidades. Se guardará como borrador y podrás editarla hasta enviarla.</p>
            <div x-cloak>
                <section class="border rounded p-3 mb-3" x-show="lowStock.length">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <h3 class="h6 mb-0 text-body"><i class="fa-solid fa-triangle-exclamation text-warning me-1" aria-hidden="true"></i> Medicamentos en alerta</h3>
                        <button type="button" class="btn btn-sm btn-outline-primary" :disabled="lines.length >= 100"
                            @click="lowStock.slice(0, 100 - lines.length).forEach(item => add(item.id))">Agregar todos los de alerta</button>
                    </div>
                    <ul class="list-group list-group-flush">
                        <template x-for="item in lowStock" :key="item.id">
                            <li class="list-group-item px-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span><strong x-text="item.description"></strong> <span class="text-body-secondary" x-text="item.presentation"></span>
                                    <small class="d-block" x-text="'Stock: ' + item.stock + ' · Mínimo: ' + item.minimum_stock"></small>
                                </span>
                                <button class="btn btn-sm btn-outline-primary" type="button" :disabled="lines.length >= 100" @click="add(item.id)">Agregar</button>
                            </li>
                        </template>
                    </ul>
                </section>
                <div class="d-flex flex-wrap gap-2 align-items-end mb-3">
                    <div class="flex-grow-1">
                        <label class="form-label" for="requested-medication">Agregar otro medicamento</label>
                        <select id="requested-medication" class="form-select" x-model="selected">
                            <option value="">Seleccionar medicamento</option>
                            <template x-for="item in candidates" :key="item.id">
                                <option :value="String(item.id)" x-text="item.description + ' · ' + item.presentation"></option>
                            </template>
                        </select>
                    </div>
                    <button type="button" class="btn btn-outline-primary" @click="add(selected)" :disabled="!selected || lines.length >= 100">
                        <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Agregar
                    </button>
                </div>
                <div class="list-group mb-3" x-show="lines.length">
                    <template x-for="(line, index) in lines" :key="line.medication_id">
                        <div class="list-group-item d-flex flex-wrap gap-2 align-items-center justify-content-between">
                            <input type="hidden" :name="'items[' + index + '][medication_id]'" :value="line.medication_id">
                            <strong x-text="catalog.find(item => String(item.id) === String(line.medication_id))?.description ?? 'Medicamento no disponible'"></strong>
                            <div class="d-flex flex-wrap align-items-end gap-2">
                                <label class="form-label mb-0">Cantidad
                                    <input class="form-control" style="width: 8rem" required type="number" min="1" max="1000000000"
                                        :name="'items[' + index + '][quantity]'" x-model.number="line.quantity">
                                </label>
                                <button class="btn btn-outline-danger" type="button" @click="lines.splice(index, 1)" aria-label="Quitar medicamento">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
                <label class="form-label" for="request-notes">Observaciones</label>
                <textarea class="form-control mb-3" id="request-notes" name="notes" maxlength="500" rows="2">{{ old('notes', $editingRequest?->notes) }}</textarea>
                <button type="submit" class="btn btn-primary" :disabled="!lines.length"><i class="fa-solid fa-floppy-disk me-1"></i>Guardar borrador</button>
            </div>
        </div>
    </form>
@else
    <p class="alert alert-info">Registra un medicamento activo en esta sede para crear una solicitud.</p>
@endif
