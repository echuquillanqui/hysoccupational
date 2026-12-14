@extends('layouts.app')
@section('content')
<div class="container-fluid py-3">
    <header class="configuration-header mb-3 d-flex flex-wrap align-items-center justify-content-between gap-3"><div class="configuration-heading"><h1 class="mb-1">SIG · Panel gerencial</h1><p class="mb-0">{{ $workSite ? $workSite->company->legal_name.' · '.$workSite->name : 'Consolidado operativo' }} · información para la toma de decisiones</p></div><a class="btn btn-outline-primary flex-shrink-0" href="{{ asset('docs/instructivo-sig-gerencial.pdf') }}" target="_blank" rel="noopener"><i class="fa-solid fa-file-pdf me-1"></i>Instructivo PDF</a></header>
    @include('access.feedback')
    @include('shared.date-filter', ['url' => route('home'), 'label' => 'Período de análisis'])
    @if($kpis['pending'] || $kpis['critical_stock'] || $kpis['unvalued'])
    <div class="alert alert-warning d-flex flex-wrap align-items-center gap-3" role="status"><i class="fa-solid fa-triangle-exclamation"></i><strong>Alertas de gestión</strong><span>{{ $kpis['pending'] }} atenciones pendientes</span><span>{{ $kpis['critical_stock'] }} medicamentos con stock crítico</span><span>{{ $kpis['unvalued'] }} atenciones finalizadas sin valorizar</span></div>
    @endif
    <section class="row g-3 mb-4" aria-label="Indicadores principales">
        @foreach([['fa-file-medical','Órdenes registradas',$kpis['orders'],'primary'],['fa-circle-check','Atenciones finalizadas',$kpis['completed'].' · '.$kpis['completion_rate'].'%','success'],['fa-clock','Atenciones pendientes',$kpis['pending'],'warning'],['fa-user-plus','Pacientes nuevos',$kpis['patients'],'info'],['fa-stethoscope','Registros clínicos',$kpis['clinical'],'primary'],['fa-ban','Órdenes anuladas',$kpis['cancelled'],'danger']] as [$icon,$label,$value,$color])
        <div class="col-sm-6 col-xl-2"><div class="card h-100 border-0 shadow-sm"><div class="card-body"><i class="fa-solid {{ $icon }} text-{{ $color }} mb-2"></i><div class="small text-body-secondary">{{ $label }}</div><div class="h3 fw-bold mb-0">{{ $value }}</div></div></div></div>
        @endforeach
    </section>
    <section class="row g-3 mb-4">
        <div class="col-xl-8"><div class="card h-100 border-0 shadow-sm"><div class="card-body"><h2 class="h5 fw-bold">Demanda y resolución de atenciones</h2><p class="small text-body-secondary">Órdenes registradas frente a órdenes finalizadas por día.</p><div style="height:320px"><canvas data-sig-trend='@json($trend)' role="img" aria-label="Tendencia de órdenes y atenciones finalizadas"></canvas></div></div></div></div>
        <div class="col-xl-4"><div class="card h-100 border-0 shadow-sm"><div class="card-body"><h2 class="h5 fw-bold">Composición por vínculo laboral</h2><div style="height:320px"><canvas data-sig-doughnut='@json($affiliations)' role="img" aria-label="Atenciones por vínculo laboral"></canvas></div></div></div></div>
    </section>
    @if($managementReports->isNotEmpty())
    <section class="mb-4" aria-labelledby="custom-reports-title">
        <div class="d-flex justify-content-between align-items-center gap-3 mb-2"><div><h2 id="custom-reports-title" class="h4 fw-bold mb-1">Reportes personalizados</h2><p class="small text-body-secondary mb-0">Gráficos publicados desde el constructor de reportes.</p></div><a class="btn btn-sm btn-outline-primary" href="{{ route('management-reports.index') }}"><i class="fa-solid fa-sliders me-1"></i>Administrar</a></div>
        <div class="row g-3">
            @foreach($managementReports as $item)
            <div class="col-xl-6"><article class="card h-100 border-0 shadow-sm"><div class="card-body"><div class="d-flex justify-content-between align-items-start gap-2 mb-2"><div><h3 class="h5 fw-bold mb-1">{{ $item['report']->name }}</h3><p class="small text-body-secondary mb-0">{{ $item['result']['metric_label'] }} · Total {{ number_format($item['result']['total'], 2) }}</p></div><a class="btn btn-sm btn-outline-danger flex-shrink-0" href="{{ route('management-reports.pdf', $item['report']) }}"><i class="fa-solid fa-file-pdf me-1"></i>PDF</a></div><div style="height:330px"><canvas data-management-chart='@json(['type' => $item['report']->definition['chart_type'], 'label' => $item['result']['metric_label'], 'rows' => $item['result']['rows']])' role="img" aria-label="{{ $item['report']->name }}"></canvas></div></div></article></div>
            @endforeach
        </div>
    </section>
    @endif
    <section class="row g-3 mb-4">
        <div class="col-xl-6"><div class="card h-100 border-0 shadow-sm"><div class="card-body"><h2 class="h5 fw-bold">Diagnósticos CIE-10 más frecuentes</h2><div style="height:330px"><canvas data-sig-bars='@json($diagnoses)' data-chart-label="Atenciones" role="img" aria-label="Diagnósticos frecuentes"></canvas></div>@if($diagnoses->isEmpty())<p class="text-body-secondary text-center">No hay diagnósticos registrados en el período.</p>@endif</div></div></div>
        <div class="col-xl-6"><div class="card h-100 border-0 shadow-sm"><div class="card-body"><h2 class="h5 fw-bold">Áreas de trabajo con mayor demanda</h2><div style="height:330px"><canvas data-sig-bars='@json($areas)' data-chart-label="Órdenes" role="img" aria-label="Atenciones por área de trabajo"></canvas></div>@if($areas->isEmpty())<p class="text-body-secondary text-center">No hay áreas registradas en el período.</p>@endif</div></div></div>
    </section>
    <section class="row g-3 mb-4">
        @foreach([['fa-prescription-bottle-medical','Recetas emitidas',$kpis['prescriptions']],['fa-pills','Recetas dispensadas',$kpis['dispensed'].' · '.$kpis['dispensing_rate'].'%'],['fa-capsules','Unidades entregadas',number_format($kpis['units'],0,',','.')],['fa-boxes-stacked','Stock crítico',$kpis['critical_stock']],['fa-coins','Valor de farmacia','S/ '.number_format($kpis['pharmacy_value'],2)],['fa-file-invoice-dollar','Atenciones valorizadas','S/ '.number_format($kpis['valuation'],2)]] as [$icon,$label,$value])
        <div class="col-sm-6 col-lg-4 col-xl-2"><div class="card h-100 border-0 shadow-sm"><div class="card-body"><i class="fa-solid {{ $icon }} text-primary mb-2"></i><div class="small text-body-secondary">{{ $label }}</div><div class="h4 fw-bold mb-0">{{ $value }}</div></div></div></div>
        @endforeach
    </section>
    <div class="card border-0 shadow-sm"><div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3"><div><h2 class="h5 fw-bold mb-1">Lectura ejecutiva</h2><p class="mb-0 text-body-secondary">La tasa de resolución es {{ $kpis['completion_rate'] }}% y la dispensación de recetas alcanza {{ $kpis['dispensing_rate'] }}%. Revisa prioritariamente los pendientes, el stock crítico y las atenciones sin valorizar.</p></div>@if(auth()->user()->hasPermission('dashboard.export'))<div class="d-flex gap-2"><a class="btn btn-outline-primary" href="{{ route('home.export',['format'=>'xlsx']+$dates->parameters()) }}"><i class="fa-solid fa-file-excel me-1"></i>Excel</a><a class="btn btn-outline-primary" href="{{ route('home.export',['format'=>'pdf']+$dates->parameters()) }}"><i class="fa-solid fa-file-pdf me-1"></i>PDF</a></div>@endif</div></div>
</div>
@endsection
