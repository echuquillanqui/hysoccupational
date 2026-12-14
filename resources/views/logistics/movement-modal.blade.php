@php
    $bag = 'movement'.$item->id;
    $invalid = $errors->getBag($bag)->any();
    $canEnter = auth()->user()->hasPermission('logistics.movement.entry');
    $canExit = $item->inventory_type !== 'first_aid' && auth()->user()->hasPermission('logistics.movement.exit');
    $defaultType = $canEnter ? 'entrada' : 'salida';
@endphp
<div class="modal fade" id="{{ $bag }}" tabindex="-1" aria-labelledby="{{ $bag }}-title" @if($invalid) data-show-modal @endif>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form class="modal-content configuration-modal" method="POST" action="{{ route('logistics.movement', [$site, $item->id]) }}" x-data="{ type: @js($invalid ? old('type', $defaultType) : $defaultType) }">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title h5" id="{{ $bag }}-title">Registrar movimiento</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p><strong>{{ $item->description }}</strong> · Stock actual {{ $item->stock }}</p>
                @if ($invalid)
                    <ul class="alert alert-danger">@foreach ($errors->getBag($bag)->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
                @endif
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label for="{{ $bag }}-type" class="form-label">Tipo</label>
                        <select class="form-select" id="{{ $bag }}-type" name="type" x-model="type">
                            @if($canEnter)<option value="entrada">Entrada manual</option>@endif
                            @if($canExit)<option value="salida" @selected($invalid && old('type') === 'salida')>Salida manual</option>@endif
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label for="{{ $bag }}-quantity" class="form-label">Cantidad</label>
                        <input class="form-control" id="{{ $bag }}-quantity" type="number" min="1" max="1000000000" name="quantity" required value="{{ $invalid ? old('quantity') : '' }}">
                    </div>
                    <div class="col-sm-6">
                        <label for="{{ $bag }}-date" class="form-label">Fecha del movimiento</label>
                        <input class="form-control" id="{{ $bag }}-date" type="date" name="occurred_on" required max="{{ today('America/Lima')->toDateString() }}"
                            value="{{ $invalid ? old('occurred_on') : today('America/Lima')->toDateString() }}">
                    </div>
                    <div class="col-12">
                        <label for="{{ $bag }}-reason" class="form-label">Motivo o referencia</label>
                        <input class="form-control" id="{{ $bag }}-reason" name="reason" maxlength="250" required value="{{ $invalid ? old('reason') : '' }}">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button class="btn btn-primary" type="submit">Guardar movimiento</button>
            </div>
        </form>
    </div>
</div>
