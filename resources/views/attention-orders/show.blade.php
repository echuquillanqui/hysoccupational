@extends('layouts.app')

@section('content')
<div class="container">
    <header class="configuration-header mb-4">
        <div class="configuration-heading">
            <a class="configuration-back" href="{{ route('attention-orders.index') }}"><i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i> Órdenes de atención</a>
            <h1 class="mb-1">Orden {{ sprintf('OA-%06d', $order->id) }}</h1>
            <p class="mb-0">{{ $site->company->legal_name }} · {{ $site->name }}</p>
        </div>
    </header>
    @include('access.feedback')
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-4">Paciente</dt><dd class="col-sm-8">{{ $order->first_names }} {{ $order->last_names }}</dd>
                <dt class="col-sm-4">Documento</dt><dd class="col-sm-8">{{ \App\Models\Patient::DOCUMENT_TYPES[$order->document_type] }} {{ $order->document_number }}</dd>
                <dt class="col-sm-4">Tipo de atención</dt><dd class="col-sm-8"><span class="badge text-bg-info">{{ \App\Http\Controllers\AttentionOrderController::CARE_TYPES[$order->care_type] ?? $order->care_type }}</span></dd>
                <dt class="col-sm-4">Vínculo</dt><dd class="col-sm-8">{{ $order->affiliation === 'kolpa' ? 'KOLPA' : 'CONTRATA · '.$order->contractor }}</dd>
                <dt class="col-sm-4">Puesto de trabajo</dt><dd class="col-sm-8">{{ $order->job_title ?? '—' }}</dd>
                <dt class="col-sm-4">Área de trabajo</dt><dd class="col-sm-8">{{ $order->work_area ?? '—' }}</dd>
                <dt class="col-sm-4">Motivo de atención</dt><dd class="col-sm-8 text-break">{{ $order->reason ?? '—' }}</dd>
                <dt class="col-sm-4">Fecha de atención</dt><dd class="col-sm-8">{{ \Illuminate\Support\Carbon::parse($order->attention_date)->format('d/m/Y') }}</dd>
                <dt class="col-sm-4">Registro en Lima</dt><dd class="col-sm-8">{{ \Illuminate\Support\Carbon::parse($order->created_at, 'UTC')->setTimezone('America/Lima')->format('d/m/Y H:i') }}</dd>
                <dt class="col-sm-4">Registrado por</dt><dd class="col-sm-8">{{ $order->responsible }}</dd>
            </dl>
            <div class="mt-3">@include('attention-orders.actions')</div>
        </div>
    </div>
</div>
@endsection
