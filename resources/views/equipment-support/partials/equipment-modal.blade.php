@php($editing = isset($item) && $item)
<div class="modal fade" id="equipment-{{ $editing ? $item->id : 'new' }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable"><form class="modal-content" method="POST" action="{{ $editing ? route('equipment-support.equipment.update', $item) : route('equipment-support.equipment.store') }}">
        @csrf @if($editing) @method('PUT') @endif
        <div class="modal-header"><h2 class="modal-title h5">{{ $editing ? 'Editar equipo' : 'Registrar equipo' }}</h2><button class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <div class="modal-body"><div class="row g-3">
            <div class="col-md-3"><label class="form-label">Código *</label><input class="form-control" name="code" maxlength="40" required value="{{ old('code', $item->code ?? '') }}"></div>
            <div class="col-md-5"><label class="form-label">Nombre del equipo *</label><input class="form-control" name="name" maxlength="160" required value="{{ old('name', $item->name ?? '') }}"></div>
            <div class="col-md-4"><label class="form-label">Categoría *</label><input class="form-control" name="category" maxlength="100" required placeholder="Computadora, impresora, equipo médico..." value="{{ old('category', $item->category ?? '') }}"></div>
            <div class="col-md-3"><label class="form-label">Marca</label><input class="form-control" name="brand" maxlength="100" value="{{ old('brand', $item->brand ?? '') }}"></div>
            <div class="col-md-3"><label class="form-label">Modelo</label><input class="form-control" name="model" maxlength="120" value="{{ old('model', $item->model ?? '') }}"></div>
            <div class="col-md-3"><label class="form-label">Número de serie</label><input class="form-control" name="serial_number" maxlength="120" value="{{ old('serial_number', $item->serial_number ?? '') }}"></div>
            <div class="col-md-3"><label class="form-label">Estado *</label><select class="form-select" name="status" required>@foreach(\App\Models\EquipmentAsset::STATUSES as $key=>$label)<option value="{{ $key }}" @selected(old('status',$item->status ?? 'operational')===$key)>{{ $label }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label">Ubicación</label><input class="form-control" name="location" maxlength="160" value="{{ old('location', $item->location ?? '') }}"></div>
            <div class="col-md-4"><label class="form-label">Responsable</label><input class="form-control" name="responsible" maxlength="160" value="{{ old('responsible', $item->responsible ?? '') }}"></div>
            <div class="col-md-2"><label class="form-label">Adquisición</label><input class="form-control" type="date" name="acquisition_date" value="{{ old('acquisition_date', isset($item) ? $item->acquisition_date?->format('Y-m-d') : '') }}"></div>
            <div class="col-md-2"><label class="form-label">Garantía hasta</label><input class="form-control" type="date" name="warranty_until" value="{{ old('warranty_until', isset($item) ? $item->warranty_until?->format('Y-m-d') : '') }}"></div>
            <div class="col-12"><label class="form-label">Observaciones</label><textarea class="form-control" rows="3" name="notes" maxlength="5000">{{ old('notes', $item->notes ?? '') }}</textarea></div>
            <div class="col-12"><input type="hidden" name="active" value="0"><div class="form-check"><input class="form-check-input" type="checkbox" name="active" value="1" id="equipment-active-{{ $editing ? $item->id : 'new' }}" @checked(old('active',$item->active ?? true))><label class="form-check-label" for="equipment-active-{{ $editing ? $item->id : 'new' }}">Equipo activo en el inventario</label></div></div>
        </div></div>
        <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Guardar equipo</button></div>
    </form></div>
</div>
