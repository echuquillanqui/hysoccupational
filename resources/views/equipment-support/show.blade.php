@extends('layouts.app')

@section('content')
<div class="container">
    @php($actor = auth()->user())
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
        <div><a class="small" href="{{ route('equipment-support.index',['tab'=>'incidents']) }}"><i class="fa-solid fa-arrow-left me-1"></i>Volver a averías</a><h1 class="h3 mt-2 mb-1">AV-{{ str_pad($incident->id,6,'0',STR_PAD_LEFT) }} · {{ $incident->subject }}</h1><p class="text-body-secondary mb-0">{{ $site->name }} · Reportada {{ $incident->reported_at->format('d/m/Y H:i') }}</p></div>
        <div class="d-flex gap-2"><span class="badge fs-6 text-bg-{{ ['low'=>'secondary','medium'=>'info','high'=>'warning','urgent'=>'danger'][$incident->priority] }}">{{ \App\Models\EquipmentIncident::PRIORITIES[$incident->priority] }}</span><span class="badge fs-6 text-bg-primary">{{ \App\Models\EquipmentIncident::STATUSES[$incident->status] }}</span></div>
    </div>
    @include('access.feedback')

    <div class="row g-3">
        <div class="col-lg-8">
            <section class="card border-0 shadow-sm mb-3"><div class="card-header"><h2 class="h5 mb-0">Detalle de la avería</h2></div><div class="card-body">
                <dl class="row mb-0"><dt class="col-sm-4">Equipo</dt><dd class="col-sm-8">{{ $incident->asset->code }} · {{ $incident->asset->name }}</dd><dt class="col-sm-4">Tipo</dt><dd class="col-sm-8">{{ $incident->caseType?->name ?? 'Sin especificar' }}</dd><dt class="col-sm-4">Registrado por</dt><dd class="col-sm-8">{{ $incident->creator->name }}</dd><dt class="col-sm-4">Asignado a</dt><dd class="col-sm-8">{{ $incident->assignee?->name ?? 'Sin asignar' }}</dd><dt class="col-sm-4">Descripción</dt><dd class="col-sm-8" style="white-space:pre-wrap">{{ $incident->description }}</dd>@if($incident->resolution)<dt class="col-sm-4">Solución</dt><dd class="col-sm-8" style="white-space:pre-wrap">{{ $incident->resolution }}</dd>@endif @if($incident->cost!==null)<dt class="col-sm-4">Costo</dt><dd class="col-sm-8">S/ {{ number_format($incident->cost,2) }}</dd>@endif</dl>
            </div></section>

            <section class="card border-0 shadow-sm"><div class="card-header"><h2 class="h5 mb-0">Historial y seguimiento</h2></div><div class="card-body d-grid gap-3">
                @foreach($incident->comments as $comment)<article class="border rounded p-3 {{ $comment->is_internal ? 'bg-body-tertiary' : '' }}"><div class="d-flex justify-content-between gap-2"><strong>{{ $comment->user->name }}</strong><small class="text-body-secondary">{{ $comment->created_at->format('d/m/Y H:i') }}</small></div>@if($comment->is_internal)<span class="badge text-bg-secondary mb-2">Nota interna</span>@endif<div style="white-space:pre-wrap">{{ $comment->message }}</div>@if($comment->attachment_path)<a class="btn btn-sm btn-outline-primary mt-2" href="{{ route('equipment-support.attachments.show',[$incident,$comment]) }}"><i class="fa-solid fa-paperclip me-1"></i>{{ $comment->attachment_name }}</a>@endif</article>@endforeach
                @if($actor->hasPermission('equipment-support.comment') && !in_array($incident->status,['closed','cancelled'],true))
                    <form method="POST" enctype="multipart/form-data" action="{{ route('equipment-support.comments.store',$incident) }}">@csrf<label class="form-label fw-semibold">Agregar seguimiento</label><textarea class="form-control mb-2" name="message" rows="4" maxlength="10000" required></textarea><div class="row g-2 align-items-end"><div class="col-md"><label class="form-label">Adjunto</label><input class="form-control" type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx"></div><div class="col-md-auto"><input type="hidden" name="is_internal" value="0"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="is_internal" value="1" id="internal"><label class="form-check-label" for="internal">Nota interna</label></div></div><div class="col-md-auto"><button class="btn btn-primary">Agregar seguimiento</button></div></div></form>
                @endif
            </div></section>
        </div>
        <aside class="col-lg-4">
            <section class="card border-0 shadow-sm mb-3"><div class="card-header"><h2 class="h5 mb-0">Datos del equipo</h2></div><div class="card-body"><p class="fw-semibold mb-1">{{ $incident->asset->name }}</p><p class="small text-body-secondary">{{ $incident->asset->category }} · {{ trim($incident->asset->brand.' '.$incident->asset->model) }}</p><dl class="small row mb-0"><dt class="col-5">Código</dt><dd class="col-7">{{ $incident->asset->code }}</dd><dt class="col-5">Serie</dt><dd class="col-7">{{ $incident->asset->serial_number ?: '—' }}</dd><dt class="col-5">Ubicación</dt><dd class="col-7">{{ $incident->asset->location ?: '—' }}</dd><dt class="col-5">Responsable</dt><dd class="col-7">{{ $incident->asset->responsible ?: '—' }}</dd></dl></div></section>
            @if($actor->hasPermission('equipment-support.manage'))
                <section class="card border-0 shadow-sm"><div class="card-header"><h2 class="h5 mb-0">Gestionar avería</h2></div><form class="card-body" method="POST" action="{{ route('equipment-support.incidents.update',$incident) }}">@csrf @method('PATCH')<label class="form-label">Estado</label><select class="form-select mb-3" name="status">@foreach(\App\Models\EquipmentIncident::STATUSES as $key=>$label)<option value="{{ $key }}" @selected($incident->status===$key)>{{ $label }}</option>@endforeach</select><label class="form-label">Asignado a</label><select class="form-select mb-3" name="assigned_to"><option value="">Sin asignar</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected($incident->assigned_to===$user->id)>{{ $user->name }}</option>@endforeach</select><label class="form-label">Solución aplicada</label><textarea class="form-control mb-3" name="resolution" rows="4" maxlength="10000">{{ old('resolution',$incident->resolution) }}</textarea><label class="form-label">Costo (S/)</label><input class="form-control mb-3" type="number" step="0.01" min="0" name="cost" value="{{ old('cost',$incident->cost) }}"><button class="btn btn-primary w-100">Guardar cambios</button></form></section>
            @endif
        </aside>
    </div>
</div>
@endsection
