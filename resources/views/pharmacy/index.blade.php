@extends('layouts.app')

@section('content')
<div class="container">
    <header class="configuration-header mb-3">
        <div class="configuration-heading">
            <h1 class="mb-1">Farmacia</h1>
            <p class="mb-0">{{ $site?->name ?? 'Entrega de recetas' }}</p>
        </div>
    </header>
    @include('access.feedback')
    @if (session('prescription_stock_alert'))
        <p class="alert alert-warning" role="alert">Stock mínimo o agotado tras la entrega. {{ implode(', ', session('prescription_stock_alert')) }}.</p>
    @endif
    @if (!$site)
        <p class="alert alert-info">Selecciona una sede para consultar las recetas.</p>
    @else
        <nav class="nav nav-pills mb-3" aria-label="Estado de entrega">
            @foreach (['pending' => 'Pendientes', 'dispensed' => 'Entregadas'] as $key => $label)
                <a class="nav-link {{ $status === $key ? 'active' : '' }}"
                    href="{{ route('pharmacy.index', ['status' => $key] + $dates->parameters()) }}"
                    @if ($status === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        @include('shared.date-filter', [
            'url' => route('pharmacy.index'), 'label' => $status === 'pending' ? 'Fecha de receta' : 'Fecha de entrega',
            'preserve' => ['status' => $status],
        ])
        <section class="configuration-directory mb-3">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0" aria-label="Cola de Farmacia">
                    <thead class="table-light">
                        <tr><th scope="col">Paciente</th><th scope="col">Receta</th><th scope="col">Medicamentos recetados</th>
                            <th scope="col">Estado y confirmación</th><th scope="col">Opciones</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($recipes as $recipe)
                            <tr>
                                <th scope="row">{{ $recipe->last_names }}, {{ $recipe->first_names }}
                                    <small class="d-block fw-normal text-body-secondary">{{ $recipe->document_number }}</small>
                                </th>
                                <td>{{ sprintf('RM-%06d', $recipe->id) }}</td>
                                <td>{{ $items->get($recipe->id)?->count() ?? 0 }}</td>
                                <td>@include('clinical-history.dispensing-status', ['prescription' => $recipe])</td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-primary text-nowrap" data-bs-toggle="modal"
                                        data-bs-target="#pharmacy-detail-{{ $recipe->id }}"
                                        @if ($errors->any() && (string) old('detail_recipe') === (string) $recipe->id)
                                            x-data x-init="$nextTick(() => $el.click())"
                                        @endif>
                                        <i class="fa-solid fa-eye me-1" aria-hidden="true"></i> Ver detalle
                                    </button>
                                    @if (($authorization = $authorizations->get($recipe->id))?->status === 'pending')
                                        <span class="badge text-bg-warning d-block mt-1">Esperando supervisor</span>
                                    @elseif (($authorization ?? null)?->status === 'approved')
                                        <span class="badge text-bg-info d-block mt-1">Código disponible</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-body-secondary py-3">{{ $status === 'pending' ? 'No hay recetas pendientes de entrega.' : 'No hay recetas entregadas para este filtro.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        @foreach ($recipes as $recipe)
            @include('pharmacy.detail-modal', ['recipe' => $recipe, 'authorization' => $authorizations->get($recipe->id)])
        @endforeach
        {{ $recipes->links('pagination::bootstrap-5') }}
    @endif
</div>
@endsection
