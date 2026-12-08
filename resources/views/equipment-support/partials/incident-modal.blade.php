<div class="modal fade" id="incident-new" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable"><form class="modal-content" method="POST" enctype="multipart/form-data" action="{{ route('equipment-support.incidents.store') }}">
        @csrf<div class="modal-header"><h2 class="modal-title h5">Reportar avería</h2><button class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <div class="modal-body"><div class="row g-3">
            <div class="col-md-7"><label class="form-label">Equipo *</label><select class="form-select" name="equipment_asset_id" required><option value="">Selecciona...</option>@foreach($assets as $asset)<option value="{{ $asset->id }}" @selected(old('equipment_asset_id')==$asset->id)>{{ $asset->code }} · {{ $asset->name }}</option>@endforeach</select></div>
            <div class="col-md-5"><label class="form-label">Tipo de caso</label><select class="form-select" name="equipment_case_type_id"><option value="">Sin especificar</option>@foreach($types as $type)<option value="{{ $type->id }}" @selected(old('equipment_case_type_id')==$type->id)>{{ $type->name }}</option>@endforeach</select></div>
            <div class="col-md-8"><label class="form-label">Asunto *</label><input class="form-control" name="subject" maxlength="180" required value="{{ old('subject') }}"></div>
            <div class="col-md-4"><label class="form-label">Prioridad *</label><select class="form-select" name="priority" required>@foreach(\App\Models\EquipmentIncident::PRIORITIES as $key=>$label)<option value="{{ $key }}" @selected(old('priority','medium')===$key)>{{ $label }}</option>@endforeach</select></div>
            @if($actor->hasPermission('equipment-support.manage'))<div class="col-12"><label class="form-label">Asignar a</label><select class="form-select" name="assigned_to"><option value="">Sin asignar</option>@foreach($users as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach</select></div>@endif
            <div class="col-12"><label class="form-label">Descripción de la avería *</label><textarea class="form-control" rows="5" name="description" maxlength="10000" required>{{ old('description') }}</textarea></div>
            <div class="col-12"><label class="form-label">Evidencia</label><input class="form-control" type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx"><div class="form-text">Imagen, PDF u Office. Máximo 10 MB.</div></div>
        </div></div>
        <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Registrar avería</button></div>
    </form></div>
</div>
