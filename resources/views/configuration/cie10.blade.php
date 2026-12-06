@extends('layouts.app')
@section('content')
<div class="container configuration-page">
    @php($actor=auth()->user())
    @php($fields=[['code','Código CIE-10','text',16,true],['description','Descripción','text',1000,true]])
    <header class="configuration-header mb-4"><div class="configuration-heading"><h1 class="mb-1">Catálogo CIE-10</h1><p class="mb-0">Consulta, registra y actualiza los diagnósticos disponibles en las historias clínicas.</p></div>
        @if($actor->hasPermission('configuration.create'))<button class="btn btn-info configuration-create" type="button" data-bs-toggle="modal" data-bs-target="#cie10"><i class="fa-solid fa-plus me-1"></i>Nuevo código</button>@endif
    </header>
    @include('access.feedback')
    <div class="card mb-3"><div class="card-body"><form method="GET" action="{{ route('configuration.cie10.index') }}" class="row g-2 align-items-end"><div class="col-md-8"><label class="form-label" for="cie10-q">Buscar por código o descripción</label><input class="form-control" id="cie10-q" name="q" type="search" maxlength="100" value="{{ $search }}" placeholder="Ej. A00 o cólera"></div><div class="col-auto"><button class="btn btn-primary"><i class="fa-solid fa-magnifying-glass me-1"></i>Buscar</button></div>@if($search!=='')<div class="col-auto"><a class="btn btn-outline-secondary" href="{{ route('configuration.cie10.index') }}">Limpiar</a></div>@endif</form></div></div>
    <section class="configuration-directory mb-3"><div class="configuration-directory-header"><h2 class="h5 mb-0">Códigos registrados</h2><span class="configuration-count">{{ $codes->total() }}</span></div>
        <div class="table-responsive"><table class="table configuration-table align-middle mb-0"><thead class="table-light"><tr><th>Código</th><th>Descripción</th><th>Uso clínico</th><th>Opciones</th></tr></thead><tbody>
            @forelse($codes as $code)<tr><th><span class="configuration-record"><i class="fa-solid fa-notes-medical"></i><span>{{ $code->code }}</span></span></th><td>{{ $code->description }}</td><td><span class="configuration-count">{{ $code->diagnoses_count }}</span></td><td>@if($actor->hasPermission('configuration.edit'))<button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#cie10{{ $code->id }}">Editar</button>@else<span class="text-body-secondary">Solo lectura</span>@endif</td></tr>
            @empty<tr><td colspan="4" class="configuration-empty">No se encontraron códigos CIE-10.</td></tr>@endforelse
        </tbody></table></div>
    </section>
    {{ $codes->links('pagination::bootstrap-5') }}
    @if($actor->hasPermission('configuration.create'))@include('configuration.form-modal',['bag'=>'cie10','label'=>'código CIE-10','fields'=>$fields,'url'=>route('configuration.cie10.store'),'editing'=>false])@endif
    @if($actor->hasPermission('configuration.edit'))@foreach($codes as $record)@include('configuration.form-modal',['bag'=>'cie10'.$record->id,'label'=>'código CIE-10','fields'=>$fields,'url'=>route('configuration.cie10.update',$record),'editing'=>true])@endforeach @endif
</div>
@endsection
