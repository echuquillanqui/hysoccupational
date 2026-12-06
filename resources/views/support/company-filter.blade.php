<div class="card mb-3"><div class="card-body py-3">
    <form method="GET" action="{{ route('support.index') }}" class="row g-2 align-items-end">
        <input type="hidden" name="tab" value="{{ $filterTab }}">
        <div class="col-md-7 col-xl-5"><label class="form-label" for="support-company-filter-{{ $filterTab }}">Filtrar por empresa</label><select class="form-select" id="support-company-filter-{{ $filterTab }}" name="company_id"><option value="">Todas las empresas ({{ $ticketStats[$filterTab==='history'?'history':'active'] }})</option>@foreach($companies as $company)@php($companyTickets=$filterTab==='history'?$company->history_support_tickets_count:$company->active_support_tickets_count)<option value="{{ $company->id }}" @selected((int)$companyId===$company->id)>{{ $company->legal_name }} · {{ $companyTickets }} ticket{{ $companyTickets===1?'':'s' }}</option>@endforeach</select></div>
        <div class="col-auto"><button class="btn btn-primary"><i class="fa-solid fa-filter me-1"></i>Aplicar filtro</button></div>
        @if($companyId)<div class="col-auto"><a class="btn btn-outline-secondary" href="{{ route('support.index',['tab'=>$filterTab]) }}">Quitar filtro</a></div>@endif
    </form>
</div></div>
