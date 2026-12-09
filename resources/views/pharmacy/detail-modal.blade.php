@php($canDispense = !$recipe->dispensing_completed_at && !$recipe->reversed_at && auth()->user()->hasPermission('pharmacy.dispense'))
@php($restoreInput = $errors->any() && (string) old('detail_recipe') === (string) $recipe->id)
<div class="modal fade" id="pharmacy-detail-{{ $recipe->id }}" tabindex="-1" aria-labelledby="pharmacy-title-{{ $recipe->id }}">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title h6" id="pharmacy-title-{{ $recipe->id }}">{{ $recipe->last_names }}, {{ $recipe->first_names }}</h2>
                    <p class="small text-body-secondary mb-0">{{ sprintf('RM-%06d', $recipe->id) }} · {{ $recipe->document_number }}</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body"
                @if ($canDispense)
                    x-data="{
                        partial: false,
                        excess: false,
                        differences: {},
                        updateDelivery() {
                            this.differences = Object.fromEntries(Array.from(this.$el.querySelectorAll('[data-delivery-total]')).map(input => {
                                const total = input.valueAsNumber;
                                const prescribed = Number(input.dataset.prescribed);
                                return [input.dataset.deliveryTotal, total < prescribed ? 'less' : (total > prescribed ? 'more' : 'exact')];
                            }));
                            this.partial = Object.values(this.differences).includes('less');
                            this.excess = Object.values(this.differences).includes('more');
                        }
                    }"
                    x-init="updateDelivery()"
                    @input="if ($event.target.matches('[data-delivery-total]')) updateDelivery()"
                @endif>
            @if ($restoreInput)
                @include('access.feedback')
            @endif
            @if ($canDispense)
                <div class="alert alert-warning py-2" x-cloak x-show="partial">
                    <i class="fa-solid fa-triangle-exclamation me-1" aria-hidden="true"></i>
                    Estás entregando menos de lo recetado. Debes indicar el motivo.
                </div>
                <div class="alert alert-danger py-2" x-cloak x-show="excess">
                    <i class="fa-solid fa-triangle-exclamation me-1" aria-hidden="true"></i>
                    Estás entregando más de lo recetado. Debes indicar el motivo.
                </div>
            @endif
            <div class="table-responsive">
                <table class="table table-sm align-middle small mb-2">
                    <thead><tr><th scope="col">Medicamento</th><th scope="col">Dosis y frecuencia</th><th scope="col">Recetado</th>
                        <th scope="col">Entregado</th><th scope="col">Por entregar</th>
                        <th scope="col">Stock actual</th>
                        @if ($canDispense)<th scope="col">Total tras esta entrega</th>@endif
                        <th scope="col">Motivo de diferencia</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($items->get($recipe->id, []) as $item)
                            @php($remaining = max(0, $item->quantity - $item->delivered_quantity))
                            <tr>
                                <td>{{ $item->description }} · {{ $item->presentation }}</td>
                                <td>{{ $item->posology }}</td>
                                <td>{{ $item->quantity }}</td>
                                <td>{{ $item->delivered_quantity }}</td>
                                <td>{{ $remaining }}</td>
                                <td @class(['text-danger fw-semibold' => $remaining && (!$item->active || $item->stock < $remaining)])>
                                    {{ $item->stock }}{{ !$item->active ? ' · Inactivo' : '' }}
                                </td>
                                @if ($canDispense)
                                    <td>
                                        <input class="form-control form-control-sm" type="number" step="1" data-delivery-total="{{ $item->id }}" data-prescribed="{{ $item->quantity }}"
                                            form="dispense-{{ $recipe->id }}" name="totals[{{ $item->id }}]"
                                            aria-label="Total entregado de {{ $item->description }}"
                                            min="{{ $item->delivered_quantity }}" max="{{ $item->delivered_quantity + max(0, $item->stock) }}"
                                            value="{{ $restoreInput ? old('totals.'.$item->id) : $item->delivered_quantity + ($item->active ? min($remaining, $item->stock) : 0) }}" required>
                                    </td>
                                @endif
                                <td>
                                    @if ($canDispense)
                                        <textarea class="form-control form-control-sm" rows="2" maxlength="500"
                                            form="dispense-{{ $recipe->id }}" name="partial_reasons[{{ $item->id }}]"
                                            aria-label="Motivo de diferencia de {{ $item->description }}" placeholder="Indica el motivo"
                                            x-show="differences[{{ $item->id }}] !== 'exact'" :disabled="differences[{{ $item->id }}] === 'exact'"
                                            :required="differences[{{ $item->id }}] !== 'exact'">{{ $restoreInput ? old('partial_reasons.'.$item->id, $item->partial_reason) : $item->partial_reason }}</textarea>
                                        <span class="text-body-secondary" x-show="differences[{{ $item->id }}] === 'exact'">{{ $item->partial_reason ?: '—' }}</span>
                                    @else
                                        {{ $item->partial_reason ?: '—' }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($history = $movements->get($recipe->id))
                <details class="small mb-3" @if (!$recipe->dispensing_completed_at) open @endif>
                    <summary class="fw-semibold">Historial de entregas y devoluciones</summary>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th scope="col">Fecha y hora</th><th scope="col">Medicamento</th><th scope="col">Movimiento</th><th scope="col">Unidades</th>
                                <th scope="col">Stock antes</th><th scope="col">Stock tras la entrega o devolución</th><th scope="col">Motivo</th></tr></thead>
                            <tbody>
                                @foreach ($history as $movement)
                                    <tr>
                                        <td>{{ \Illuminate\Support\Carbon::parse($movement->created_at)->setTimezone('America/Lima')->format('d/m/Y H:i') }}</td>
                                        <td>{{ $movement->description }}</td>
                                        <td>{{ $movement->type === 'entrada' ? 'Devolución' : 'Entrega' }}</td>
                                        <td>{{ $movement->quantity }}</td>
                                        <td>{{ $movement->stock_after + ($movement->type === 'entrada' ? -$movement->quantity : $movement->quantity) }}</td>
                                        <td>{{ $movement->stock_after }}</td>
                                        <td class="text-break">{{ $movement->partial_reason ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            @endif
            @if ($canDispense)
                <p class="small text-body-secondary">Indica el total acumulado que habrá recibido el paciente al confirmar.</p>
                <form method="POST" action="{{ route('pharmacy.dispense', $recipe->id) }}" id="dispense-{{ $recipe->id }}"
                    class="d-flex flex-wrap justify-content-end align-items-center gap-3">
                    @csrf
                    <input type="hidden" name="detail_recipe" value="{{ $recipe->id }}">
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" name="delivered" id="deliver-{{ $recipe->id }}" value="1" required>
                        <label class="form-check-label small" for="deliver-{{ $recipe->id }}">Medicamentos entregados</label>
                    </div>
                    <button class="btn btn-primary btn-sm" type="submit">
                        <i class="fa-solid fa-check me-1" aria-hidden="true"></i>
                        <span x-text="excess ? 'Confirmar entrega mayor a la receta' : (partial ? 'Confirmar entrega parcial' : 'Confirmar entrega completa')">Confirmar entrega</span>
                    </button>
                </form>
            @endif
            @if ($recipe->dispensing_completed_at && !$recipe->reversed_at && auth()->user()->hasPermission('pharmacy.reverse'))
                <hr>
                @if (($authorization ?? null)?->status === 'pending')
                    <p class="alert alert-warning mb-0"><i class="fa-solid fa-clock me-1"></i>La reversión está esperando aprobación del supervisor.</p>
                @elseif (($authorization ?? null)?->status === 'approved')
                    <form method="POST" action="{{ route('authorizations.execute', $authorization) }}" style="max-width: 28rem">
                        @csrf
                        <input type="hidden" name="detail_recipe" value="{{ $recipe->id }}">
                        <label class="form-label fw-semibold" for="reverse-code-{{ $authorization->id }}">Código de reversión</label>
                        <div class="input-group">
                            <input class="form-control font-monospace" id="reverse-code-{{ $authorization->id }}" name="code"
                                inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" placeholder="000000" required>
                            <button class="btn btn-danger" type="submit">Revertir entrega</button>
                        </div>
                        <small class="text-body-secondary">{{ 3 - $authorization->failed_attempts }} intentos · El código vence en 5 minutos.</small>
                    </form>
                @else
                <form method="POST" action="{{ route('pharmacy.reversal.request', $recipe->id) }}">
                    @csrf
                    <input type="hidden" name="detail_recipe" value="{{ $recipe->id }}">
                    <label class="form-label fw-semibold" for="reverse-reason-{{ $recipe->id }}">Motivo de reversión de la entrega</label>
                    <textarea class="form-control mb-2" id="reverse-reason-{{ $recipe->id }}" name="reason" rows="3" minlength="20" maxlength="1000" required></textarea>
                    <p class="small text-body-secondary">La entrega original permanecerá en el historial. Si el supervisor autoriza, se generarán movimientos de devolución.</p>
                    <button class="btn btn-outline-danger btn-sm" type="submit"><i class="fa-solid fa-rotate-left me-1"></i>Solicitar reversión</button>
                </form>
                @endif
            @elseif ($recipe->reversed_at)
                <p class="alert alert-warning mb-0">Esta entrega fue revertida el {{ \Illuminate\Support\Carbon::parse($recipe->reversed_at)->format('d/m/Y H:i') }}.</p>
            @endif
            </div>
        </div>
    </div>
</div>
