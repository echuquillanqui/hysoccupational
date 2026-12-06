@extends('layouts.app')
@section('content')
<div class="container">
    <header class="configuration-header mb-3"><div class="configuration-heading"><h1 class="mb-1">Solicitar soporte</h1><p class="mb-0">{{ $site->company->legal_name }} · {{ $site->name }}</p></div></header>
    @include('access.feedback')
    <div class="card mb-3"><div class="card-body"><h2 class="h5">Nueva solicitud</h2><form method="POST" action="{{ route('support.request') }}" class="row g-3">@csrf
        <div class="col-md-9"><label class="form-label">Asunto *</label><input class="form-control" name="subject" maxlength="200" value="{{ old('subject') }}" required></div>
        <div class="col-md-3"><label class="form-label">Urgencia</label><select class="form-select" name="priority"><option value="low">Baja</option><option value="medium" selected>Media</option><option value="high">Alta</option><option value="urgent">Urgente</option></select></div>
        <div class="col-12"><label class="form-label">Describe el problema *</label><textarea class="form-control" name="description" rows="4" maxlength="10000" required>{{ old('description') }}</textarea></div>
        <div class="col-12"><button class="btn btn-primary"><i class="fa-solid fa-headset me-1"></i>Enviar solicitud</button></div>
    </form></div></div>
    <section class="configuration-directory"><div class="configuration-directory-header"><h2 class="h5 mb-0">Mis solicitudes</h2><span class="configuration-count">{{ $tickets->total() }}</span></div><table class="table configuration-table align-middle mb-0"><thead><tr><th>Ticket</th><th>Asunto</th><th>Urgencia</th><th>Estado</th><th>Actualización</th><th>Opciones</th></tr></thead><tbody>
        @forelse($tickets as $ticket)<tr><th>ST-{{ str_pad($ticket->id,6,'0',STR_PAD_LEFT) }}</th><td>{{ $ticket->subject }}</td><td>{{ ['low'=>'Baja','medium'=>'Media','high'=>'Alta','urgent'=>'Urgente'][$ticket->priority] }}</td><td><span class="badge text-bg-{{ in_array($ticket->status,['resolved','closed'])?'success':($ticket->status==='waiting'?'warning':'info') }}">{{ ['open'=>'Abierto','in_progress'=>'En progreso','waiting'=>'En espera','resolved'=>'Resuelto','closed'=>'Cerrado','cancelled'=>'Anulado'][$ticket->status] }}</span></td><td>{{ $ticket->updated_at->setTimezone('America/Lima')->format('d/m/Y H:i') }}</td><td>@if(in_array($ticket->status,['open','in_progress','waiting']))<a class="btn btn-sm btn-outline-primary" href="{{ route('support.portal',['ticket'=>$ticket->id]) }}"><i class="fa-solid fa-comments me-1"></i>Abrir chat</a>@else<span class="small text-body-secondary">Finalizado</span>@endif</td></tr>
        @empty<tr><td colspan="6" class="configuration-empty">Todavía no has registrado solicitudes.</td></tr>@endforelse
    </tbody></table></section>{{ $tickets->links('pagination::bootstrap-5') }}
</div>
@endsection
