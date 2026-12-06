@extends('layouts.app')

@section('content')
<div class="container">
    @php($canCreate = $site && auth()->user()->hasPermission('contractors.create'))
    <header class="configuration-header mb-4">
        <div class="configuration-heading">
            <h1 class="mb-1">Contratistas</h1>
            <p class="mb-0">{{ $site?->company->legal_name ?? 'Catálogo de contratas por empresa' }}</p>
        </div>
        @if ($canCreate)
            <button class="btn btn-info configuration-create" type="button" data-bs-toggle="modal" data-bs-target="#new-contractor">
                <i class="fa-solid fa-plus me-1" aria-hidden="true"></i> Nueva contrata
            </button>
        @endif
    </header>
    @include('access.feedback')
    @if ($site)
        @include('shared.date-filter', [
            'url' => route('contractors.index'), 'label' => 'Fecha de registro',
            'searchField' => ['label' => 'Buscar contrata', 'value' => $search, 'placeholder' => 'Nombre de la contrata', 'max' => 180],
        ])
        <section class="configuration-directory mb-3">
            <div class="configuration-directory-header">
                <h2 class="h5 mb-0">Contratas registradas</h2><span class="configuration-count">{{ $contractors->total() }}</span>
            </div>
            <table class="table configuration-table align-middle mb-0" role="table" aria-label="Contratistas registrados">
                <thead class="table-light"><tr><th scope="col">Contrata</th><th scope="col">Fecha de registro</th></tr></thead>
                <tbody>
                    @forelse ($contractors as $contractor)
                        <tr>
                            <th scope="row"><span class="configuration-record"><i class="fa-solid fa-building" aria-hidden="true"></i>{{ $contractor->name }}</span></th>
                            <td><span class="configuration-mobile-label" aria-hidden="true">Fecha de registro</span>{{ \Illuminate\Support\Carbon::parse($contractor->created_at)->setTimezone('America/Lima')->format('d/m/Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="configuration-empty">No hay contratas para mostrar.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
        {{ $contractors->links('pagination::bootstrap-5') }}
    @else
        <p class="alert alert-info">Necesitas una sede activa para consultar las contratas de su empresa.</p>
    @endif

    @if ($canCreate)
        <div class="modal fade" id="new-contractor" tabindex="-1" aria-labelledby="new-contractor-title" @if($errors->hasAny(['name', 'site_id'])) data-show-modal @endif>
            <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
                <form class="modal-content configuration-modal" method="POST" action="{{ route('contractors.store') }}">
                    @csrf
                    <input type="hidden" name="site_id" value="{{ $site->id }}">
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="new-contractor-title">Nueva contrata</h2>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <label for="contractor-name" class="form-label">Nombre de la contrata</label>
                        <input class="form-control @error('name') is-invalid @enderror" name="name" id="contractor-name" value="{{ old('name') }}" required maxlength="180">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancelar</button>
                        <button class="btn btn-primary" type="submit">Guardar contrata</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
