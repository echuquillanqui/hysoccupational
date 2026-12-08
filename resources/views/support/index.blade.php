@extends('layouts.app')
@section('content')
<div class="container">
    <header class="configuration-header mb-3"><div class="configuration-heading"><h1 class="mb-1">Gestión de soporte y cobros</h1><p class="mb-0">Planes, facturación mensual y pagos</p></div></header>
    @include('access.feedback')
    <nav class="nav nav-pills mb-3" aria-label="Módulo de soporte">
        @foreach(['summary'=>'Resumen','plans'=>'Planes','subscriptions'=>'Suscripciones','billing'=>'Cobros mensuales'] as $key=>$label)
            <a class="nav-link {{ $tab===$key?'active':'' }}" href="{{ route('support.index',['tab'=>$key,'month'=>$month]) }}">{{ $label }}</a>
        @endforeach
    </nav>
    @if($ticketStats['active'] || $ticketStats['unread'])
        <div class="alert alert-info d-flex flex-wrap align-items-center gap-3" role="status"><i class="fa-solid fa-bell"></i><strong>{{ $ticketStats['active'] }} solicitud{{ $ticketStats['active']===1?'':'es' }} activa{{ $ticketStats['active']===1?'':'s' }}</strong><span>{{ $ticketStats['unread'] }} mensaje{{ $ticketStats['unread']===1?'':'s' }} sin leer</span><a class="btn btn-sm btn-primary ms-auto" href="{{ route('equipment-support.index',['tab'=>'system']) }}">Revisar solicitudes</a></div>
    @endif

    @if($tab==='summary')
        <div class="row g-3 mb-3">
            @foreach([['Suscripciones activas',$summary['active'],'fa-building'],['Facturado en el mes','S/ '.number_format($summary['billed'],2),'fa-file-invoice-dollar'],['Cobrado','S/ '.number_format($summary['paid'],2),'fa-circle-check'],['Por cobrar','S/ '.number_format($summary['pending'],2),'fa-clock'],['Solicitudes activas',$summary['tickets'],'fa-headset']] as [$label,$value,$icon])
                <div class="col-sm-6 col-xl"><div class="card h-100"><div class="card-body"><i class="fa-solid {{ $icon }} text-primary mb-2"></i><div class="small text-body-secondary">{{ $label }}</div><div class="h4 mb-0">{{ $value }}</div></div></div></div>
            @endforeach
        </div>
        <div class="card"><div class="card-body"><h2 class="h5">Historial mensual</h2><p class="text-body-secondary">Selecciona el mes en Cobros mensuales para consultar cargos, pagos y saldos por empresa.</p><a class="btn btn-primary" href="{{ route('support.index',['tab'=>'billing','month'=>$month]) }}">Ver cobros de {{ $month }}</a></div></div>
    @elseif($tab==='plans')
        <div class="card mb-3"><div class="card-body"><h2 class="h5">Nuevo plan</h2><form method="POST" action="{{ route('support.plans.store') }}" class="row g-3">@csrf
            <div class="col-md-4"><label class="form-label">Nombre *</label><input class="form-control" name="name" required maxlength="120"></div>
            <div class="col-md-2"><label class="form-label">Precio mensual *</label><input class="form-control" name="monthly_price" type="number" min="0" step="0.01" required></div>
            <div class="col-md-2"><label class="form-label">Moneda</label><input class="form-control" value="PEN" disabled><input type="hidden" name="currency" value="PEN"></div>
            <div class="col-md-2"><label class="form-label">Tickets incluidos</label><input class="form-control" name="ticket_limit" type="number" min="1"></div>
            <div class="col-md-2"><label class="form-label">Horas incluidas</label><input class="form-control" name="hours_limit" type="number" min="0.5" step="0.5"></div>
            <div class="col-12"><label class="form-label">Descripción</label><textarea class="form-control" name="description" rows="2"></textarea></div>
            <div class="col-12"><input type="hidden" name="active" value="0"><div class="form-check"><input class="form-check-input" type="checkbox" name="active" value="1" id="plan-active" checked><label class="form-check-label" for="plan-active">Plan activo</label></div></div>
            <div class="col-12"><button class="btn btn-primary">Guardar plan</button></div>
        </form></div></div>
        <div class="configuration-directory"><table class="table mb-0"><thead><tr><th>Plan</th><th>Precio</th><th>Incluye</th><th>Estado</th></tr></thead><tbody>@forelse($plans as $plan)<tr><th>{{ $plan->name }}<small class="d-block fw-normal text-body-secondary">{{ $plan->description }}</small></th><td>{{ $plan->currency }} {{ number_format($plan->monthly_price,2) }}</td><td>{{ $plan->ticket_limit?:'Sin límite' }} tickets · {{ $plan->hours_limit?:'Sin límite' }} horas</td><td><span class="badge text-bg-{{ $plan->active?'success':'secondary' }}">{{ $plan->active?'Activo':'Inactivo' }}</span></td></tr>@empty<tr><td colspan="4" class="configuration-empty">No hay planes.</td></tr>@endforelse</tbody></table></div>
    @elseif($tab==='subscriptions')
        <div class="card mb-3"><div class="card-body"><h2 class="h5">Asignar plan a empresa</h2><form method="POST" action="{{ route('support.subscriptions.store') }}" class="row g-3">@csrf
            <div class="col-md-4"><label class="form-label">Empresa *</label><select class="form-select" name="company_id" required><option value="">Seleccionar</option>@foreach($companies as $company)<option value="{{ $company->id }}">{{ $company->legal_name }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label">Plan *</label><select class="form-select" name="support_plan_id" required><option value="">Seleccionar</option>@foreach($plans->where('active',true) as $plan)<option value="{{ $plan->id }}">{{ $plan->name }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label">Precio acordado *</label><input class="form-control" name="monthly_price" type="number" min="0" step="0.01" required></div>
            <div class="col-md-1"><label class="form-label">Moneda</label><input class="form-control" value="PEN" disabled><input type="hidden" name="currency" value="PEN"></div>
            <div class="col-md-2"><label class="form-label">Día de cobro</label><input class="form-control" name="billing_day" type="number" min="1" max="28" value="1" required></div>
            <div class="col-md-3"><label class="form-label">Inicio *</label><input class="form-control" name="starts_on" type="date" value="{{ today('America/Lima')->toDateString() }}" required></div>
            <div class="col-md-3"><label class="form-label">Fin</label><input class="form-control" name="ends_on" type="date"></div>
            <div class="col-12"><label class="form-label">Notas</label><textarea class="form-control" name="notes" rows="2"></textarea></div><div class="col-12"><button class="btn btn-primary">Activar suscripción</button></div>
        </form></div></div>
        <div class="configuration-directory"><table class="table mb-0"><thead><tr><th>Empresa</th><th>Plan</th><th>Mensualidad</th><th>Vigencia</th><th>Estado</th></tr></thead><tbody>@forelse($subscriptions as $subscription)<tr><th>{{ $subscription->company->legal_name }}</th><td>{{ $subscription->plan->name }}</td><td>{{ $subscription->currency }} {{ number_format($subscription->monthly_price,2) }}</td><td>{{ $subscription->starts_on->format('d/m/Y') }} – {{ $subscription->ends_on?->format('d/m/Y')??'Indefinido' }}</td><td><form method="POST" action="{{ route('support.subscriptions.update',$subscription) }}">@csrf @method('PATCH')<select class="form-select form-select-sm" name="status" onchange="this.form.submit()">@foreach(['active'=>'Activa','suspended'=>'Suspendida','cancelled'=>'Cancelada'] as $key=>$label)<option value="{{ $key }}" @selected($subscription->status===$key)>{{ $label }}</option>@endforeach</select></form></td></tr>@empty<tr><td colspan="5" class="configuration-empty">No hay suscripciones.</td></tr>@endforelse</tbody></table></div>
    @elseif($tab==='billing')
        <div class="card mb-3"><div class="card-body"><form method="GET" action="{{ route('support.index') }}" class="d-flex flex-wrap gap-2 align-items-end" x-data @change="$el.requestSubmit()"><input type="hidden" name="tab" value="billing"><div><label class="form-label">Mes</label><input class="form-control" type="month" name="month" value="{{ $month }}"></div></form><form method="POST" action="{{ route('support.invoices.generate') }}" class="mt-2">@csrf<input type="hidden" name="month" value="{{ $month }}"><button class="btn btn-primary"><i class="fa-solid fa-gears me-1"></i>Generar cargos del mes</button></form></div></div>
        @include('support.billing-table')
    @endif
</div>
@endsection
