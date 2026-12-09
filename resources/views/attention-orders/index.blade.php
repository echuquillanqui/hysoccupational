@extends('layouts.app')

@section('content')
<div class="container">
    <header class="configuration-header mb-4">
        <div class="configuration-heading"><h1 class="mb-1">Órdenes de atención</h1><p class="mb-0">Admisión de pacientes de la sede activa</p></div>
        @if ($site && auth()->user()->hasPermission('attention-orders.create'))
            <a class="btn btn-info configuration-create" href="{{ route('attention-orders.create') }}"><i class="fa-solid fa-plus me-1" aria-hidden="true"></i> Nueva orden</a>
        @endif
    </header>
    @include('access.feedback')
    @if (!$site)
        <p class="alert alert-info">Necesitas una sede de trabajo para registrar órdenes de atención.</p>
    @else
        @include('shared.date-filter', ['url' => route('attention-orders.index'), 'label' => 'Fecha de atención', 'extraFields'=>[['id'=>'attention-type','name'=>'type','label'=>'Tipo de atención','value'=>$type,'options'=>[''=>'Todos']+\App\Http\Controllers\AttentionOrderController::CARE_TYPES]]])
        <div class="d-flex justify-content-end mb-3"><a class="btn btn-outline-primary" href="{{ route('attention-orders.export', ['type'=>$type]+$dates->parameters()) }}"><i class="fa-solid fa-file-excel me-1"></i>Exportar Excel</a></div>
        <section class="configuration-directory mb-3">
            <table class="table configuration-table align-middle mb-0" role="table" aria-label="Órdenes registradas">
                <thead class="table-light"><tr><th>Orden</th><th>Paciente</th><th>Tipo</th><th>Vínculo</th><th>Fecha de atención</th><th>Registro en Lima</th><th>Opciones</th></tr></thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <th scope="row"><span class="configuration-record"><i class="fa-solid fa-file-medical" aria-hidden="true"></i>{{ sprintf('OA-%06d', $order->id) }}</span></th>
                            <td><span class="configuration-mobile-label" aria-hidden="true">Paciente</span>{{ $order->last_names }}, {{ $order->first_names }}</td>
                            <td><span class="badge text-bg-info">{{ \App\Http\Controllers\AttentionOrderController::CARE_TYPES[$order->care_type] ?? $order->care_type }}</span></td>
                            <td><span class="configuration-mobile-label" aria-hidden="true">Vínculo</span>{{ $order->affiliation === 'kolpa' ? 'KOLPA' : $order->contractor }}</td>
                            <td><span class="configuration-mobile-label" aria-hidden="true">Fecha de atención</span>{{ \Illuminate\Support\Carbon::parse($order->attention_date)->format('d/m/Y') }}</td>
                            <td><span class="configuration-mobile-label" aria-hidden="true">Registro en Lima</span>{{ \Illuminate\Support\Carbon::parse($order->created_at, 'UTC')->setTimezone('America/Lima')->format('d/m/Y H:i') }}</td>
                            <td class="configuration-row-actions">@include('attention-orders.actions', [
                                'showLink' => true, 'authorization' => $authorizations->get($order->id),
                            ])</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="configuration-empty">Aún no hay órdenes de atención en esta sede.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
        {{ $orders->links('pagination::bootstrap-5') }}
    @endif
</div>
@endsection
