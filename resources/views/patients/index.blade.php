@extends('layouts.app')

@section('content')
<div class="container">
    <header class="configuration-header mb-4">
        <div class="configuration-heading">
            <h1 class="mb-1">Pacientes</h1>
            <p class="mb-0">Padrón de pacientes por empresa y sede</p>
        </div>
        @if ($sites->isNotEmpty())<div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-primary" href="{{ route('patients.export') }}"><i class="fa-solid fa-file-excel me-1"></i>Exportar Excel</a>
        @if (auth()->user()->hasPermission('patients.create'))
            <a class="btn btn-outline-primary" href="{{ route('patients.template') }}"><i class="fa-solid fa-download me-1"></i>Plantilla Excel</a>
            <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#patientImport"><i class="fa-solid fa-file-import me-1"></i>Importar Excel</button>
            <a class="btn btn-info configuration-create" href="{{ route('patients.create') }}">
                <i class="fa-solid fa-user-plus me-1" aria-hidden="true"></i> Registrar paciente
            </a>
        @endif</div>@endif
    </header>
    @include('access.feedback')
    @if ($sites->isEmpty())
        <p class="alert alert-info">Necesitas una sede asignada para consultar o registrar pacientes.</p>
    @else
        @include('shared.date-filter', [
            'url' => route('patients.index'), 'label' => 'Fecha de registro',
            'searchField' => ['label' => 'Buscar paciente', 'value' => $search, 'placeholder' => 'Documento, nombre o código interno'],
            'statusField' => ['value' => $status, 'options' => ['active' => 'Activos', 'inactive' => 'Inactivos', 'all' => 'Todos']],
        ])
        <section class="configuration-directory mb-3" aria-labelledby="patients-directory">
            <div class="configuration-directory-header">
                <h2 id="patients-directory" class="h5 mb-0">Pacientes registrados</h2>
                <span class="configuration-count">{{ $patients->total() }}</span>
            </div>
            <table class="table configuration-table align-middle mb-0" role="table">
                <thead class="table-light"><tr><th>Paciente</th><th>Documento</th><th>Sede</th><th>Estado</th><th>Opciones</th></tr></thead>
                <tbody>
                    @forelse ($patients as $patient)
                        <tr>
                            <th scope="row"><span class="configuration-record"><i class="fa-solid fa-user" aria-hidden="true"></i><span>{{ $patient->last_names }}, {{ $patient->first_names }}</span></span></th>
                            <td><span class="configuration-mobile-label" aria-hidden="true">Documento</span>{{ \App\Models\Patient::DOCUMENT_TYPES[$patient->document_type] }} {{ $patient->document_number }}</td>
                            <td><span class="configuration-mobile-label" aria-hidden="true">Sede</span>{{ $patient->site->name }}<small class="d-block text-body-secondary">{{ $patient->site->company->legal_name }}</small></td>
                            <td><span class="badge {{ $patient->active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $patient->active ? 'Activo' : 'Inactivo' }}</span></td>
                            <td class="configuration-row-actions">
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('patients.show', $patient) }}"><i class="fa-solid fa-address-card me-1" aria-hidden="true"></i> Ver ficha</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="configuration-empty" colspan="5">No hay pacientes para este filtro.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
        {{ $patients->links('pagination::bootstrap-5') }}
    @endif
</div>
@if($sites->isNotEmpty() && auth()->user()->hasPermission('patients.create'))<div class="modal fade" id="patientImport" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="POST" enctype="multipart/form-data" action="{{ route('patients.import') }}">@csrf<div class="modal-header"><h2 class="modal-title h5">Importar pacientes</h2><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input class="form-control" type="file" name="file" accept=".xlsx,.xls" required></div><div class="modal-footer"><button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Importar</button></div></form></div></div>@endif
@endsection
