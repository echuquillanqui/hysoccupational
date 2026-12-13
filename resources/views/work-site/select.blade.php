@extends('layouts.app')

@section('content')
<div class="container">
    <header class="configuration-header mb-4">
        <div class="configuration-heading">
            <h1 class="mb-1">Sede de trabajo</h1>
            <p class="mb-0">Elige la sede donde trabajarás hoy, {{ today('America/Lima')->format('d/m/Y') }}.</p>
        </div>
    </header>
    @include('access.feedback')
    @if ($sites->isEmpty())
        <div class="alert alert-info">Todavía no existe una sede disponible.</div>
        @if(auth()->user()->is_system_admin)
            <a class="btn btn-primary" href="{{ route('configuration.index') }}"><i class="fa-solid fa-plus me-1"></i>Registrar empresa y sede</a>
        @endif
        <a class="btn btn-outline-primary" href="{{ route('home') }}">Volver al inicio</a>
    @else
        <form class="card border-0 shadow-sm" method="POST" action="{{ route('work-site.select') }}">
            @csrf
            <div class="card-body">
                <fieldset>
                    <legend class="h5 mb-3">Sedes disponibles</legend>
                    <div class="list-group">
                        @foreach ($sites as $site)
                            <label class="list-group-item list-group-item-action d-flex gap-3 align-items-center py-3">
                                <input class="form-check-input m-0" type="radio" name="site_id" value="{{ $site->id }}" required
                                    @checked((string) old('site_id', $current?->id ?? ($sites->count() === 1 ? $site->id : '')) === (string) $site->id)>
                                <span>
                                    <strong class="d-block"><i class="fa-solid fa-location-dot me-1 text-primary" aria-hidden="true"></i>{{ $site->name }}</strong>
                                    <small class="text-body-secondary">{{ $site->company->legal_name }}</small>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <button class="btn btn-primary mt-3" type="submit">Confirmar sede</button>
            </div>
        </form>
    @endif
</div>
@endsection
