@php($bag = $item ? 'medication'.$item->id : 'medicationNew')
<div class="modal fade" id="{{ $bag }}" tabindex="-1" aria-labelledby="{{ $bag }}-title" @if($errors->getBag($bag)->any()) data-show-modal @endif>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form class="modal-content configuration-modal" method="POST" action="{{ $item ? route('logistics.update', [$site, $item->id]) : route('logistics.store', $site) }}">
            @csrf
            @if ($item) @method('PUT') @endif
            <input type="hidden" name="inventory_type" value="{{ $item->inventory_type ?? $inventoryType }}">
            <div class="modal-header">
                <h2 class="h5 modal-title" id="{{ $bag }}-title">{{ $item ? 'Editar artículo' : ($inventoryType === 'first_aid' ? 'Registrar artículo de botiquín' : 'Registrar medicamento') }}</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    @include('configuration.fields', ['record' => $item, 'fields' => [
                        ['description', 'Descripción', 'text', 180, true],
                        ['presentation', 'Presentación', 'text', 100, true],
                    ]])
                    <div class="col-md-6">
                        <label class="form-label" for="{{ $bag }}-minimum">Stock mínimo</label>
                        <input class="form-control @error('minimum_stock', $bag) is-invalid @enderror" id="{{ $bag }}-minimum"
                            name="minimum_stock" type="number" min="0" max="1000000000" required
                            value="{{ $errors->getBag($bag)->any() ? old('minimum_stock') : ($item->minimum_stock ?? 0) }}">
                        @error('minimum_stock', $bag)<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    @if ($canValueStock)
                        <div class="col-md-6">
                            <label class="form-label" for="{{ $bag }}-cost">Costo unitario (S/)</label>
                            <input class="form-control @error('unit_cost', $bag) is-invalid @enderror" id="{{ $bag }}-cost"
                                name="unit_cost" type="number" min="0" max="99999999.99" step="0.01"
                                value="{{ $errors->getBag($bag)->any() ? old('unit_cost') : ($item->unit_cost ?? '') }}">
                            @error('unit_cost', $bag)<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @endif
                </div>
                <p class="text-body-secondary mt-3 mb-0">El stock se actualiza al registrar entradas y salidas.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>
