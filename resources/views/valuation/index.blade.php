@extends('layouts.app')

@section('content')
<div class="container">
    <header class="configuration-header mb-3">
        <div class="configuration-heading">
            <h1 class="mb-1">Valorización</h1>
            <p class="mb-0">{{ $site?->name ?? 'Valorización por sede' }}</p>
        </div>
    </header>
    @include('access.feedback')

    @if (!$site)
        <p class="alert alert-info">Selecciona una sede para consultar su valorización.</p>
    @else
        <nav class="nav nav-pills gap-2 mb-3" aria-label="Tipos de valorización">
            @foreach (['medicamentos' => $canValueStock, 'atenciones' => $canViewAttentions] as $key => $allowed)
                @if ($allowed)
                    <a class="nav-link {{ $tab === $key ? 'active' : '' }}" href="{{ route('valuation.index', ['tab' => $key]) }}"
                        @if ($tab === $key) aria-current="page" @endif>{{ ucfirst($key) }}</a>
                @endif
            @endforeach
        </nav>
        @include('shared.date-filter', [
            'url' => route('valuation.index'), 'preserve' => ['tab' => $tab],
            'label' => $tab === 'medicamentos' ? 'Fecha del movimiento' : 'Fecha de atención',
            'searchField' => $tab === 'medicamentos'
                ? ['label' => 'Buscar medicamento', 'value' => $search, 'placeholder' => 'Nombre o código']
                : ['label' => 'Buscar paciente', 'value' => $search, 'placeholder' => 'Nombre o documento'],
            'statusField' => $tab === 'atenciones' ? [
                'value' => $status, 'options' => ['finalizadas' => 'Finalizadas', 'pendientes' => 'Pendientes', 'todas' => 'Todas'],
            ] : null,
            'extraFields' => $tab === 'medicamentos' ? [[
                'id' => 'valuation-contractor', 'name' => 'contractor', 'label' => 'Contrata', 'value' => $contractor,
                'options' => ['' => 'Todas las empresas', 'kolpa' => 'KOLPA'] + $contractorOptions->all(), 'searchable' => true,
            ]] : [],
        ])
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body py-3 d-flex flex-wrap align-items-center gap-3">
                <div>
                    <div class="small text-body-secondary">Valor neto de medicamentos entregados</div>
                    <strong class="fs-5">S/ {{ number_format($summary->total ?? 0, 2) }}</strong>
                </div>
                <span class="badge text-bg-light">{{ $rows->total() }} registros</span>
                @if ($summary->missing)
                    <span class="badge text-bg-warning">
                        {{ $summary->missing }} movimientos sin costo
                    </span>
                @endif
                <div class="d-flex flex-wrap gap-2 ms-md-auto">
                    @foreach (['xlsx' => 'Excel', 'pdf' => 'PDF'] as $format => $label)
                        <a class="btn btn-sm btn-outline-primary"
                            href="{{ route('valuation.index', ['tab' => $tab, 'status' => $status, 'q' => $search, 'contractor' => $contractor, 'format' => $format] + $dates->parameters()) }}">
                            Exportar {{ $label }}
                        </a>
                    @endforeach
                </div>
                @if ($tab === 'medicamentos' && auth()->user()->hasPermission('logistics.view'))
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('logistics.index', ['site' => $site->id]) }}">Abrir inventario</a>
                @endif
            </div>
        </div>
        @if ($tab === 'medicamentos')
            <section class="configuration-directory mb-3">
                <div class="configuration-directory-header"><h2 class="h6 mb-0">Resumen por contrata</h2></div>
                <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>Empresa</th><th>Unidades netas</th><th>Importe sin IGV</th><th>Observaciones</th></tr></thead>
                    <tbody>@forelse($contractorTotals as $total)<tr>
                        <th>{{ $total->affiliation === 'kolpa' ? 'KOLPA' : ($total->contractor ?? 'Contrata sin identificar') }}</th>
                        <td>{{ number_format($total->units) }}</td><td>S/ {{ number_format($total->total ?? 0, 2) }}</td>
                        <td>{{ $total->missing ? $total->missing.' movimientos sin costo' : 'Completo' }}</td>
                    </tr>@empty<tr><td colspan="4" class="text-center text-body-secondary py-3">No existen movimientos para este filtro.</td></tr>@endforelse</tbody>
                </table></div>
            </section>
            @include('valuation.medications')
        @else
            @include('valuation.attentions')
        @endif
        {{ $rows->links('pagination::bootstrap-5') }}
    @endif
</div>
@endsection
