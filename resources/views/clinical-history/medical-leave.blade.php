@if ($canIssueLeave)
    <section class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <h2 class="h6 mb-3">{{ $leave ? 'Editar descanso médico' : 'Nuevo descanso médico' }}</h2>
            <form method="POST" action="{{ route('clinical-history.medical-leave.save', $order->id) }}"
                x-data="{
                    start: @js(old('starts_on', $leave?->starts_on ?? \App\Support\WorkSite::date())),
                    end: @js(old('ends_on', $leave?->ends_on ?? \App\Support\WorkSite::date())),
                    get days() {
                        const days = (Date.parse(this.end) - Date.parse(this.start)) / 86400000 + 1;
                        return days >= 1 ? days : null;
                    },
                    get maxDays() {
                        const days = (Date.parse('9999-12-31') - Date.parse(this.start)) / 86400000 + 1;
                        return days >= 1 ? days : null;
                    },
                    changeDays(input) {
                        const days = input.valueAsNumber;
                        if (!this.start || !input.validity.valid || !Number.isInteger(days)) return;

                        const end = new Date(Date.parse(this.start) + (days - 1) * 86400000);
                        this.end = end.toISOString().slice(0, 10);
                    }
                }">
                @csrf
                @method('PUT')
                <div class="row g-3 small">
                    <div class="col-sm-4">
                        <label class="form-label mb-1" for="leave-start">Desde</label>
                        <input class="form-control form-control-sm" type="date" id="leave-start" name="starts_on"
                            max="9999-12-31" x-model="start" @change="if (!end || end < start) end = start" required>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label mb-1" for="leave-end">Hasta</label>
                        <input class="form-control form-control-sm" type="date" id="leave-end" name="ends_on"
                            max="9999-12-31" x-model="end" :min="start" required>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label mb-1" for="leave-days">Días de descanso</label>
                        <input class="form-control form-control-sm" type="number" id="leave-days" min="1" step="1"
                            :value="days ?? ''" :max="maxDays" :disabled="!start" @input="changeDays($event.target)" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label mb-1" for="leave-diagnosis">Diagnóstico médico</label>
                        <textarea class="form-control form-control-sm" id="leave-diagnosis" name="diagnosis" rows="3" maxlength="1500" required>{{ old('diagnosis', \Illuminate\Support\Str::limit($diagnosis ?? '', 1500, '')) }}</textarea>
                    </div>
                </div>
                <div class="d-flex justify-content-end mt-3">
                    <button class="btn btn-primary btn-sm" type="submit">
                        <i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i> Guardar descanso médico
                    </button>
                </div>
            </form>
        </div>
    </section>
@endif

@if ($leave)
    @php
        $number = sprintf('DM-%06d', $leave->id);
        $download = route('clinical-history.medical-leave.pdf', $order->id);
        $preview = route('clinical-history.medical-leave.pdf', ['order' => $order->id, 'preview' => 1]);
    @endphp
    <section class="card border-0 shadow-sm">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h2 class="h6 mb-1">Descanso médico {{ $number }}</h2>
                <p class="small text-body-secondary mb-0">
                    {{ \Illuminate\Support\Carbon::parse($leave->starts_on)->format('d/m/Y') }} al
                    {{ \Illuminate\Support\Carbon::parse($leave->ends_on)->format('d/m/Y') }}
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#clinical-pdf-preview"
                    data-pdf-preview="{{ $preview }}" data-pdf-download="{{ $download }}" data-pdf-title="Descanso médico · {{ $number }}">
                    <i class="fa-solid fa-eye me-1" aria-hidden="true"></i> Vista previa
                </button>
                <a class="btn btn-sm btn-primary" href="{{ $download }}">
                    <i class="fa-solid fa-file-pdf me-1" aria-hidden="true"></i> Descargar PDF A4
                </a>
            </div>
        </div>
    </section>
    @include('clinical-history.preview-modal')
@elseif (!$canIssueLeave)
    <p class="alert alert-secondary">Esta atención no tiene un descanso médico registrado.</p>
@endif
