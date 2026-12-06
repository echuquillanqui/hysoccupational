@if ($canEditDiet)
    <section class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <h2 class="h6 mb-3">{{ $diet ? 'Editar solicitud de dieta' : 'Nueva solicitud de dieta' }}</h2>
            @php
                $standardDiets = ['Hipograsa', 'Hipocalórica'];
                $savedType = old('diet_type', $diet?->diet_type);
                $otherDiet = filled($savedType) && !in_array($savedType, $standardDiets, true);
            @endphp
            <form method="POST" action="{{ route('clinical-history.diet.save', $order->id) }}"
                x-data="{
                    start: @js(old('starts_on', $diet?->starts_on ?? \App\Support\WorkSite::date())),
                    end: @js(old('ends_on', $diet?->ends_on ?? \App\Support\WorkSite::date())),
                    type: @js($otherDiet ? 'other' : $savedType),
                    diagnoses: @js(old('diagnosis', $diet?->diagnosis) ?? '').split(/\r?\n/).map(line => line.trim()).filter(Boolean),
                    otherDiagnosis: '',
                    showOther: false,
                    chooseDiagnosis(select) {
                        const value = select.value;
                        if (!value) return;
                        select.value = '';
                        if (value === '__other__') {
                            this.showOther = true;
                            this.$nextTick(() => this.$refs.otherDiagnosis.focus());
                            return;
                        }
                        this.addDiagnosis(value);
                    },
                    addDiagnosis(value) {
                        const diagnosis = value.trim();
                        if (diagnosis && !this.diagnoses.includes(diagnosis)) this.diagnoses.push(diagnosis);
                    },
                    addOther() {
                        this.addDiagnosis(this.otherDiagnosis);
                        this.otherDiagnosis = '';
                        this.showOther = false;
                    }
                }">
                @csrf
                @method('PUT')
                <div class="row g-3 small">
                    <div class="col-md-6">
                        <label class="form-label mb-1" for="diet-type">Opciones de dieta</label>
                        <select class="form-select form-select-sm" id="diet-type" x-model="type" :name="type === 'other' ? null : 'diet_type'">
                            <option value="">Sin especificar</option>
                            @foreach ($standardDiets as $type)
                                <option value="{{ $type }}">{{ $type }}</option>
                            @endforeach
                            <option value="other">Otra dieta</option>
                        </select>
                        <div class="mt-2" x-show="type === 'other'">
                            <label class="form-label mb-1" for="diet-other">Especifica la dieta</label>
                            <input class="form-control form-control-sm" id="diet-other" name="diet_type"
                                value="{{ $otherDiet ? $savedType : '' }}" :disabled="type !== 'other'" maxlength="180">
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <label class="form-label mb-1" for="diet-start">Fecha de inicio</label>
                        <input class="form-control form-control-sm" type="date" id="diet-start" name="starts_on"
                            x-model="start" @change="if (!end || end < start) end = start" required>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <label class="form-label mb-1" for="diet-end">Fecha de término</label>
                        <input class="form-control form-control-sm" type="date" id="diet-end" name="ends_on"
                            x-model="end" :min="start" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label mb-1" for="diet-diagnosis-picker">Agregar diagnóstico</label>
                        <select class="form-select form-select-sm mb-2" id="diet-diagnosis-picker" @change="chooseDiagnosis($event.target)">
                            <option value="">Selecciona un diagnóstico</option>
                            <optgroup label="Diagnósticos de la historia">
                                @forelse ($historyDiagnoses as $historyDiagnosis)
                                    <option value="{{ $historyDiagnosis }}">{{ $historyDiagnosis }}</option>
                                @empty
                                    <option disabled>Sin diagnósticos registrados</option>
                                @endforelse
                            </optgroup>
                            <optgroup label="Opciones del formato">
                                <option>OBESIDAD I</option>
                                <option>DIABÉTICO II</option>
                                <option>OBESIDAD III</option>
                                <option>HIPERTENSO</option>
                                <option>DIABÉTICO</option>
                                <option value="__other__">OTRAS</option>
                            </optgroup>
                        </select>
                        <div class="input-group input-group-sm mb-2" x-show="showOther">
                            <input class="form-control" type="text" aria-label="Otro diagnóstico" placeholder="Escribe otro diagnóstico"
                                x-ref="otherDiagnosis" x-model="otherDiagnosis" maxlength="1500" @keydown.enter.prevent="addOther()">
                            <button class="btn btn-outline-primary" type="button" @click="addOther()" :disabled="!otherDiagnosis.trim()">Agregar</button>
                        </div>
                        <input type="hidden" name="diagnosis" :value="diagnoses.join('\n')">
                        <table class="table table-sm align-middle mb-0" aria-label="Diagnósticos seleccionados">
                            <thead><tr><th scope="col">Diagnóstico</th><th scope="col" class="text-end">Opción</th></tr></thead>
                            <tbody>
                                <tr x-show="!diagnoses.length"><td colspan="2" class="text-body-secondary">Sin diagnósticos seleccionados.</td></tr>
                                <template x-for="(diagnosis, index) in diagnoses" :key="index + '-' + diagnosis">
                                    <tr>
                                        <td class="text-break" x-text="diagnosis"></td>
                                        <td class="text-end">
                                            <button class="btn btn-sm btn-outline-danger" type="button" :aria-label="'Quitar ' + diagnosis"
                                                @click="diagnoses.splice(index, 1)">
                                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                        <p class="text-danger mt-1 mb-0" x-show="diagnoses.join('\n').length > 1500">Los diagnósticos superan el límite de 1500 caracteres.</p>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label mb-1" for="diet-instructions">Tipo de dieta</label>
                        <textarea class="form-control form-control-sm" id="diet-instructions" name="instructions" rows="3" maxlength="1500">{{ old('instructions', $diet?->instructions) }}</textarea>
                    </div>
                </div>
                <div class="d-flex justify-content-end mt-3">
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="diagnoses.join('\n').length > 1500">
                        <i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i> Guardar solicitud
                    </button>
                </div>
            </form>
        </div>
    </section>
@endif

@if ($diet)
    @php
        $number = sprintf('SD-%06d', $diet->id);
        $download = route('clinical-history.diet.pdf', $order->id);
    @endphp
    <section class="card border-0 shadow-sm">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h2 class="h6 mb-1">Solicitud de dieta {{ $number }}</h2>
                <p class="small text-body-secondary mb-0">{{ $diet->diet_type }}</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#clinical-pdf-preview"
                    data-pdf-preview="{{ route('clinical-history.diet.pdf', ['order' => $order->id, 'preview' => 1]) }}"
                    data-pdf-download="{{ $download }}" data-pdf-title="Solicitud de dieta · {{ $number }}">
                    <i class="fa-solid fa-eye me-1" aria-hidden="true"></i> Vista previa
                </button>
                <a class="btn btn-sm btn-primary" href="{{ $download }}">
                    <i class="fa-solid fa-file-pdf me-1" aria-hidden="true"></i> Descargar PDF A4
                </a>
            </div>
        </div>
    </section>
    @include('clinical-history.preview-modal')
@elseif (!$canEditDiet)
    <p class="alert alert-secondary">Esta atención no tiene una solicitud de dieta registrada.</p>
@endif
