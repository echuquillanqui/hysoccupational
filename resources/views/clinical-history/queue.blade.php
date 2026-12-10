@extends('layouts.app')

@section('content')
<div class="container">
    <header class="configuration-header mb-4">
        <div class="configuration-heading">
            <h1 class="mb-1">Medicina</h1>
            <p class="mb-0">{{ $site?->name ?? 'Cola de atenciones por sede' }}</p>
        </div>
    </header>
    @include('access.feedback')
    @if (!$site)
        <p class="alert alert-info">Necesitas una sede activa para abrir la cola de Medicina.</p>
    @else
        <nav class="nav nav-pills flex-wrap gap-1 mb-3" aria-label="Estado de atención">
            @foreach (['pending' => 'Pendientes', 'completed' => 'Finalizadas', 'all' => 'Todas'] as $key => $label)
                <a class="nav-link {{ $status === $key ? 'active' : '' }}" href="{{ route('clinical-history.queue', ['status' => $key, 'q' => $search] + $dates->parameters()) }}"
                    @if ($status === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        @include('shared.date-filter', [
            'url' => route('clinical-history.queue'), 'label' => 'Fecha de ingreso', 'preserve' => ['status' => $status],
            'searchField' => ['label' => 'Buscar paciente', 'value' => $search, 'placeholder' => 'Nombre o documento'],
        ])
        <section class="configuration-directory mb-3">
            <div class="configuration-directory-header">
                <h2 class="h5 mb-0">{{ match ($status) {'pending' => 'Atenciones pendientes', 'completed' => 'Atenciones finalizadas', default => 'Atenciones registradas'} }}</h2>
                <span class="configuration-count">{{ $orders->total() }}</span>
            </div>
            <table class="table configuration-table align-middle mb-0" role="table" aria-label="Cola de Medicina">
                <thead class="table-light"><tr><th scope="col">Paciente</th><th scope="col">Orden</th><th scope="col">Ingreso</th><th scope="col">Estado</th><th scope="col">Opciones</th></tr></thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <th scope="row"><span class="configuration-record"><i class="fa-solid fa-user" aria-hidden="true"></i>
                                <span>{{ $order->last_names }}, {{ $order->first_names }}<small class="d-block fw-normal text-body-secondary">{{ $order->document_number }}</small></span>
                            </span></th>
                            <td><span class="configuration-mobile-label" aria-hidden="true">Orden</span>{{ sprintf('OA-%06d', $order->id) }}</td>
                            <td><span class="configuration-mobile-label" aria-hidden="true">Ingreso</span>{{ \Illuminate\Support\Carbon::parse($order->created_at)->setTimezone('America/Lima')->format('d/m/Y H:i') }}</td>
                            <td>
                                @if ($order->completed_at)
                                    <span class="badge text-bg-success">Finalizada</span>
                                @elseif ($order->evolution_count)
                                    <span class="badge text-bg-info">En curso</span>
                                @else
                                    <span class="badge text-bg-warning">Pendiente</span>
                                @endif
                            </td>
                            <td class="configuration-row-actions">
                                <div class="d-flex flex-wrap gap-2">
                                @php($canEdit = $order->entry_id && !$order->completed_at && auth()->user()->hasPermission('clinical-history.edit'))
                                <a class="btn btn-sm btn-primary" href="{{ $canEdit ? route('clinical-history.edit', [$order->id, $order->entry_id]) : route('clinical-history.index', $order->id) }}">
                                    <i class="fa-solid {{ $canEdit ? 'fa-pen' : 'fa-notes-medical' }} me-1" aria-hidden="true"></i> {{ $canEdit ? 'Editar' : 'Ver historia' }}
                                </a>
                                @if ($order->evolution_count)
                                    @include('clinical-history.print-button', ['orderId' => $order->id, 'allDocuments' => true])
                                @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="configuration-empty" colspan="5">No hay atenciones para este filtro.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
        {{ $orders->links('pagination::bootstrap-5') }}
        @include('clinical-history.preview-modal')
    @endif
</div>
@endsection
