<section class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center gap-2 mb-3"><h2 class="h5 mb-0">Laboratorio y radiología</h2>
            @if(auth()->user()->hasPermission('clinical-history.edit'))<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#auxiliaryUpload"><i class="fa-solid fa-cloud-arrow-up me-1"></i>Subir resultados</button>@endif
        </div>
        <form method="GET" action="{{ route('clinical-history.index', $order->id) }}" class="row g-2" x-data @input.debounce.400ms="$el.requestSubmit()" @change="$el.requestSubmit()">
            <input type="hidden" name="tab" value="auxiliares"><div class="col-md-8"><input class="form-control" type="search" name="q" value="{{ $search }}" placeholder="Buscar por examen o archivo"></div>
            <div class="col-md-4"><select class="form-select" name="category"><option value="">Laboratorio y radiología</option><option value="laboratory" @selected($category==='laboratory')>Laboratorio</option><option value="radiology" @selected($category==='radiology')>Radiología</option></select></div>
        </form>
    </div>
</section>
<section class="configuration-directory mb-3"><table class="table configuration-table align-middle mb-0"><thead class="table-light"><tr><th>Fecha</th><th>Tipo</th><th>Resultado</th><th>Archivo</th><th>Subido por</th><th>Ver</th></tr></thead><tbody>
@forelse($auxiliaryFiles as $file)<tr><td>{{ \Illuminate\Support\Carbon::parse($file->exam_date)->format('d/m/Y') }}</td><td>{{ $file->category==='laboratory'?'Laboratorio':'Radiología' }}</td><th>{{ $file->title }}</th><td>{{ $file->original_name }}</td><td>{{ $file->uploader }}</td><td><button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#clinical-pdf-preview" data-pdf-preview="{{ route('clinical-history.auxiliary-exams.preview', [$order->id,$file->id]) }}" data-pdf-download="{{ route('clinical-history.auxiliary-exams.preview', [$order->id,$file->id,'download'=>1]) }}" data-pdf-title="{{ $file->title }} · {{ $file->original_name }}" title="Vista previa"><i class="fa-solid fa-eye me-1"></i>Ver</button></td></tr>
@empty<tr><td colspan="6" class="configuration-empty">No hay resultados auxiliares para este paciente.</td></tr>@endforelse
</tbody></table></section>{{ $auxiliaryFiles->links('pagination::bootstrap-5') }}
@include('clinical-history.preview-modal')
@if(auth()->user()->hasPermission('clinical-history.edit'))
<div class="modal fade" id="auxiliaryUpload" tabindex="-1" @if($errors->hasAny(['category','exam_date','title','files','files.*'])) data-show-modal @endif><div class="modal-dialog modal-lg modal-dialog-centered"><form class="modal-content" method="POST" enctype="multipart/form-data" action="{{ route('clinical-history.auxiliary-exams.store',$order->id) }}" x-data="{ rows: [1] }">@csrf
<div class="modal-header"><h2 class="h5 modal-title">Subir exámenes auxiliares</h2><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="row g-3">
<div class="col-md-4"><label class="form-label">Tipo *</label><select class="form-select" name="category" required><option value="laboratory">Laboratorio</option><option value="radiology">Radiología</option></select></div>
<div class="col-md-4"><label class="form-label">Fecha del examen *</label><input class="form-control" type="date" name="exam_date" max="{{ today('America/Lima')->toDateString() }}" value="{{ today('America/Lima')->toDateString() }}" required></div>
<div class="col-md-4"><label class="form-label">Nombre del examen *</label><input class="form-control" name="title" maxlength="180" placeholder="Ej. Hemograma completo" required></div>
<div class="col-12"><label class="form-label">Archivos PDF o imágenes *</label>@error('files')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror @error('files.*')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror<template x-for="(row,index) in rows" :key="row"><div class="input-group mb-2"><input class="form-control" type="file" name="files[]" accept="application/pdf,image/jpeg,image/png,image/webp" required><button class="btn btn-outline-danger" type="button" x-show="rows.length>1" @click="rows.splice(index,1)"><i class="fa-solid fa-trash"></i></button></div></template><button class="btn btn-sm btn-outline-primary" type="button" @click="rows.push(Date.now())" :disabled="rows.length>=20"><i class="fa-solid fa-plus me-1"></i>Agregar otro archivo</button></div>
</div></div><div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Subir resultados</button></div></form></div></div>
@endif
