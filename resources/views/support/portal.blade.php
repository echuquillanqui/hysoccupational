@extends('layouts.app')
@section('content')
<div class="container">
    <header class="configuration-header mb-3"><div class="configuration-heading"><h1 class="mb-1">Solicitar soporte</h1><p class="mb-0">{{ $site->company->legal_name }} · {{ $site->name }}</p></div></header>
    @include('access.feedback')
    <div class="card mb-3"><div class="card-body"><h2 class="h5">Nueva solicitud</h2><form method="POST" enctype="multipart/form-data" action="{{ route('support.request') }}" class="row g-3" x-data="{ kind: @js(old('request_kind','system')) }">@csrf
        <fieldset class="col-12">
            <legend class="form-label fw-semibold">¿Qué tipo de soporte necesitas?</legend>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="support-kind-card card h-100 p-3" :class="kind === 'system' ? 'border-primary bg-primary-subtle' : ''">
                        <span class="d-flex align-items-start gap-3">
                            <input class="form-check-input flex-shrink-0 mt-1" type="radio" name="request_kind" value="system" x-model="kind">
                            <span><span class="fw-semibold d-block"><i class="fa-solid fa-laptop-code me-1"></i>Soporte del sistema</span><small class="text-body-secondary">Errores, accesos o ayuda con la plataforma.</small></span>
                        </span>
                    </label>
                </div>
                <div class="col-md-6">
                    <label class="support-kind-card card h-100 p-3" :class="kind === 'equipment' ? 'border-primary bg-primary-subtle' : ''">
                        <span class="d-flex align-items-start gap-3">
                            <input class="form-check-input flex-shrink-0 mt-1" type="radio" name="request_kind" value="equipment" x-model="kind">
                            <span><span class="fw-semibold d-block"><i class="fa-solid fa-screwdriver-wrench me-1"></i>Avería de equipo</span><small class="text-body-secondary">Fallas de equipos registrados en esta sede.</small></span>
                        </span>
                    </label>
                </div>
            </div>
            @if($assets->isEmpty())<div class="alert alert-warning py-2 mt-3 mb-0" x-show="kind === 'equipment'" x-cloak>No hay equipos activos registrados en esta sede. Primero registra un equipo desde Gestión de equipos.</div>@endif
        </fieldset>
        <div class="col-md-7" x-show="kind === 'equipment'" x-cloak><label class="form-label">Equipo *</label><select class="form-select" name="equipment_asset_id" :required="kind === 'equipment'" :disabled="kind !== 'equipment'"><option value="">Selecciona...</option>@foreach($assets as $asset)<option value="{{ $asset->id }}" @selected(old('equipment_asset_id')==$asset->id)>{{ $asset->code }} · {{ $asset->name }}</option>@endforeach</select></div>
        <div class="col-md-5" x-show="kind === 'equipment'" x-cloak><label class="form-label">Tipo de avería</label><select class="form-select" name="equipment_case_type_id" :disabled="kind !== 'equipment'"><option value="">Sin especificar</option>@foreach($equipmentTypes as $type)<option value="{{ $type->id }}" @selected(old('equipment_case_type_id')==$type->id)>{{ $type->name }}</option>@endforeach</select></div>
        <div class="col-md-9"><label class="form-label">Asunto *</label><input class="form-control" name="subject" maxlength="200" value="{{ old('subject') }}" required></div>
        <div class="col-md-3"><label class="form-label">Urgencia</label><select class="form-select" name="priority"><option value="low">Baja</option><option value="medium" selected>Media</option><option value="high">Alta</option><option value="urgent">Urgente</option></select></div>
        <div class="col-12"><label class="form-label">Describe el problema *</label><textarea class="form-control" name="description" rows="4" maxlength="10000" required>{{ old('description') }}</textarea></div>
        <div class="col-12" x-show="kind === 'equipment'" x-cloak><label class="form-label">Evidencia</label><input class="form-control" type="file" name="attachment" :disabled="kind !== 'equipment'" accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx"><div class="form-text">Imagen, PDF u Office. Máximo 10 MB.</div></div>
        <div class="col-12"><button class="btn btn-primary"><i class="fa-solid fa-headset me-1"></i>Enviar solicitud</button></div>
    </form></div></div>
    <section class="configuration-directory"><div class="configuration-directory-header"><h2 class="h5 mb-0">Mis solicitudes</h2><span class="configuration-count">{{ $requests->total() }}</span></div><table class="table configuration-table align-middle mb-0"><thead><tr><th>Solicitud</th><th>Tipo</th><th>Asunto</th><th>Urgencia</th><th>Estado</th><th>Actualización</th><th>Opciones</th></tr></thead><tbody>
        @forelse($requests as $item)@php($statusLabel = $item->kind === 'equipment' ? \App\Models\EquipmentIncident::STATUSES[$item->status] : ['open'=>'Abierto','in_progress'=>'En progreso','waiting'=>'En espera','resolved'=>'Resuelto','closed'=>'Cerrado','cancelled'=>'Anulado'][$item->status])<tr><th>{{ $item->kind === 'equipment' ? 'AV' : 'ST' }}-{{ str_pad($item->id,6,'0',STR_PAD_LEFT) }}</th><td>{{ $item->kind === 'equipment' ? 'Equipo' : 'Sistema' }}@if($item->equipment_name)<small class="d-block text-body-secondary">{{ $item->equipment_name }}</small>@endif</td><td>{{ $item->subject }}</td><td>{{ ['low'=>'Baja','medium'=>'Media','high'=>'Alta','urgent'=>'Urgente'][$item->priority] }}</td><td><span class="badge text-bg-{{ in_array($item->status,['resolved','closed'])?'success':($item->status==='waiting'?'warning':'info') }}">{{ $statusLabel }}</span></td><td>{{ \Carbon\Carbon::parse($item->updated_at)->setTimezone('America/Lima')->format('d/m/Y H:i') }}</td><td>@if($item->kind === 'equipment')<a class="btn btn-sm btn-outline-primary" href="{{ route('equipment-support.show',$item->id) }}"><i class="fa-solid fa-eye me-1"></i>Ver seguimiento</a>@elseif(in_array($item->status,['open','in_progress','waiting']))<a class="btn btn-sm btn-outline-primary" href="{{ route('support.portal',['ticket'=>$item->id]) }}"><i class="fa-solid fa-comments me-1"></i>Abrir chat</a>@else<span class="small text-body-secondary">Finalizado</span>@endif</td></tr>
        @empty<tr><td colspan="7" class="configuration-empty">Todavía no has registrado solicitudes.</td></tr>@endforelse
    </tbody></table></section>{{ $requests->links('pagination::bootstrap-5') }}
</div>
@endsection
