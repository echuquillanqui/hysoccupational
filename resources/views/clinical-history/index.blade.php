@extends('layouts.app')

@section('content')
<div class="container">
    <header class="configuration-header mb-4">
        <div class="configuration-heading">
            <a class="configuration-back" href="{{ route('clinical-history.queue') }}"><i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i> Medicina</a>
            <h1 class="mb-1">Historia clínica</h1>
            <p class="mb-0">{{ $order->first_names }} {{ $order->last_names }} · {{ $order->document_number }}</p>
        </div>
    </header>
    @include('access.feedback')
    @include('clinical-history.tabs')
    @if (request()->query('tab') === 'historial')
        @include('clinical-history.past-visits')
    @elseif (request()->query('tab') === 'auxiliares')
        @include('clinical-history.auxiliary-exams')
    @elseif (request()->query('tab') === 'receta')
        @include('clinical-history.prescriptions')
    @elseif (request()->query('tab') === 'descanso')
        @include('clinical-history.medical-leave')
    @elseif (request()->query('tab') === 'dieta')
        @include('clinical-history.diet')
    @elseif (request()->query('tab') === 'referencia')
        <section class="card border-0 shadow-sm">
            <div class="card-body"><p class="mb-0 text-body-secondary">El registro de este documento se habilitará en una próxima etapa.</p></div>
        </section>
    @else
    @if ($order->completed_at)
        <p class="alert alert-success">Atención finalizada.</p>
    @elseif ($hasEntries && auth()->user()->hasPermission('clinical-history.status'))
        <form class="mb-3" method="POST" action="{{ route('clinical-history.complete', $order->id) }}"
            data-confirm-action="¿Finalizar esta atención?" data-confirm-label="Finalizar atención">
            @csrf
            <button class="btn btn-outline-success" type="submit"><i class="fa-solid fa-check me-1" aria-hidden="true"></i> Finalizar atención</button>
        </form>
    @endif
    <section class="configuration-directory mb-3">
        <div class="configuration-directory-header"><h2 class="h5 mb-0">Evoluciones registradas</h2><span class="configuration-count">{{ $entries->total() }}</span></div>
        <table class="table configuration-table align-middle mb-0" role="table" aria-label="Evoluciones clínicas">
            <thead class="table-light"><tr><th scope="col">Fecha y hora</th><th scope="col">Diagnóstico</th><th scope="col">Registrado por</th><th scope="col">Opciones</th></tr></thead>
            <tbody>
                @forelse ($entries as $entry)
                    <tr>
                        <th scope="row">{{ $entry->occurred_at->copy()->setTimezone('America/Lima')->format('d/m/Y H:i') }}</th>
                        <td><span class="configuration-mobile-label" aria-hidden="true">Diagnóstico</span>{{ $entry->diagnoses->isNotEmpty() ? $entry->diagnoses->pluck('code.code')->implode(', ') : \Illuminate\Support\Str::limit($entry->diagnosis ?? '—', 100) }}</td>
                        <td><span class="configuration-mobile-label" aria-hidden="true">Registrado por</span>{{ $entry->is_draft ? 'Pendiente de completar' : $entry->author->name }}</td>
                        <td class="configuration-row-actions">@include('clinical-history.actions', ['showLink' => true])</td>
                    </tr>
                @empty
                    <tr><td class="configuration-empty" colspan="4">Esta orden todavía no tiene evoluciones clínicas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
    {{ $entries->links('pagination::bootstrap-5') }}
    @endif
</div>
@endsection
