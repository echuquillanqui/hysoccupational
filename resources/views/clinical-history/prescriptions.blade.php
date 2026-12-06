@if ($canPrescribe)
    <section class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <h2 class="h6 mb-3">Nueva receta</h2>
            @if ($medications->isEmpty())
                <p class="alert alert-warning mb-0">Esta sede no tiene medicamentos activos en Logística.</p>
            @else
                @php
                    $oldRows = old('items');
                    $rows = is_array($oldRows) ? array_slice(array_values(array_filter($oldRows, 'is_array')), 0, 100) : [];
                @endphp
                <form method="POST" action="{{ route('clinical-history.prescriptions.store', $order->id) }}"
                    x-data="{
                        catalog: {{ \Illuminate\Support\Js::from($medications) }},
                        rows: {{ \Illuminate\Support\Js::from($rows) }},
                        selected(row) { return this.catalog.find(item => String(item.id) === String(row.medication_id)); },
                        alreadySelected(id) {
                            return this.rows.some(row => String(row.medication_id) === String(id));
                        },
                        add(event) {
                            const id = event.target.value;
                            if (id && this.rows.length < 100 && !this.alreadySelected(id)) {
                                this.rows.push({ medication_id: id, quantity: 1, posology: '' });
                            }
                            event.target.value = '';
                        },
                        stockProblem(row) {
                            const item = this.selected(row);
                            return !item || Number(item.stock) === 0 || Number(row.quantity) > item.stock;
                        }
                    }">
                    @csrf
                    <input type="hidden" name="submission_id" value="{{ \Illuminate\Support\Str::isUuid(old('submission_id')) ? old('submission_id') : \Illuminate\Support\Str::uuid() }}">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="prescription-diagnosis" class="form-label small mb-1">Diagnóstico</label>
                            <textarea class="form-control form-control-sm" id="prescription-diagnosis" name="diagnosis" rows="2" maxlength="5000">{{ old('diagnosis', $diagnosis) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label for="prescription-instructions" class="form-label small mb-1">Indicaciones</label>
                            <textarea class="form-control form-control-sm" id="prescription-instructions" name="instructions" rows="2" maxlength="5000">{{ old('instructions') }}</textarea>
                        </div>
                    </div>
                    <div class="row g-3 border-top py-3 small">
                        <div class="col-lg-4">
                            <label class="form-label fw-semibold mb-1" for="prescription-medication">Seleccionar medicamento</label>
                            <select class="form-select form-select-sm" id="prescription-medication" :disabled="rows.length >= 100" @change="add($event)">
                                <option value="">Elige un medicamento</option>
                                @foreach ($medications as $medication)
                                    <option value="{{ $medication->id }}" @disabled(!$medication->stock)
                                        :disabled="{{ $medication->stock ? 'false' : 'true' }} || alreadySelected({{ $medication->id }})">
                                        {{ $medication->description }} · {{ $medication->presentation }} · {{ $medication->stock ? 'Stock: '.$medication->stock : 'Agotado' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-8">
                            <h3 class="small fw-semibold mb-2">Medicamentos de la receta</h3>
                            <p class="text-body-secondary mb-0" x-show="!rows.length">Selecciona un medicamento para comenzar.</p>
                            <template x-for="(row, index) in rows" :key="index + '-' + row.medication_id">
                                <div class="border rounded p-2 mb-2">
                                    <input type="hidden" :name="'items[' + index + '][medication_id]'" :value="row.medication_id">
                                    <div class="d-flex justify-content-between gap-2 mb-2">
                                        <div class="text-break">
                                            <div class="fw-semibold" x-text="selected(row)?.description ?? 'Medicamento no disponible'"></div>
                                            <div class="text-body-secondary" x-text="selected(row)?.presentation ?? ''"></div>
                                            <div aria-live="polite" :class="stockProblem(row) ? 'text-danger' : 'text-body-secondary'"
                                                x-text="selected(row) ? (stockProblem(row) ? 'Stock insuficiente. Disponible: ' : 'Disponible: ') + selected(row).stock : ''"></div>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-danger align-self-start" aria-label="Quitar medicamento" @click="rows.splice(index, 1)">
                                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-sm-9">
                                            <label class="form-label mb-1" :for="'posology-' + index">Dosis y frecuencia</label>
                                            <input class="form-control form-control-sm" :id="'posology-' + index" :name="'items[' + index + '][posology]'" x-model="row.posology" maxlength="500" required>
                                        </div>
                                        <div class="col-sm-3">
                                            <label class="form-label mb-1" :for="'quantity-' + index">Cantidad</label>
                                            <input class="form-control form-control-sm" type="number" min="1" step="1" :max="selected(row)?.stock ?? 0"
                                                :id="'quantity-' + index" :name="'items[' + index + '][quantity]'" x-model.number="row.quantity" required>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end border-top pt-3">
                        <button type="submit" class="btn btn-sm btn-primary" :disabled="!rows.length || rows.some(row => stockProblem(row))">
                            <i class="fa-solid fa-paper-plane me-1" aria-hidden="true"></i> Enviar receta a Farmacia
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </section>
@endif

<section class="configuration-directory mb-3">
    <div class="configuration-directory-header"><h2 class="h5 mb-0">Recetas registradas</h2></div>
    <table class="table configuration-table align-middle mb-0">
        <thead class="table-light"><tr><th scope="col">Receta</th><th scope="col">Fecha</th><th scope="col">Estado</th><th scope="col">Opciones</th></tr></thead>
        <tbody>
            @forelse ($prescriptions as $prescription)
                @php
                    $number = sprintf('RM-%06d', $prescription->id);
                    $pdfParams = ['order' => $order->id, 'prescription' => $prescription->id];
                @endphp
                <tr>
                    <th scope="row">{{ $number }}</th>
                    <td>{{ \Illuminate\Support\Carbon::parse($prescription->created_at)->setTimezone('America/Lima')->format('d/m/Y H:i') }}</td>
                    <td>@include('clinical-history.dispensing-status')</td>
                    <td class="configuration-row-actions">
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#clinical-pdf-preview"
                            data-pdf-preview="{{ route('clinical-history.prescriptions.pdf', $pdfParams + ['preview' => 1]) }}"
                            data-pdf-download="{{ route('clinical-history.prescriptions.pdf', $pdfParams) }}"
                            data-pdf-title="Receta médica · {{ $number }}">
                            <i class="fa-solid fa-eye me-1" aria-hidden="true"></i> Vista previa
                        </button>
                        <a class="btn btn-sm btn-primary" href="{{ route('clinical-history.prescriptions.pdf', $pdfParams) }}">
                            <i class="fa-solid fa-file-pdf me-1" aria-hidden="true"></i> Descargar PDF A4
                        </a>
                    </td>
                </tr>
            @empty
                <tr><td class="configuration-empty" colspan="4">Todavía no hay recetas en esta atención.</td></tr>
            @endforelse
        </tbody>
    </table>
</section>
@include('clinical-history.preview-modal')
