@extends('layouts.app')

@section('content')
<div class="container">
    @php($actor = auth()->user())
    <header class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div><h1 class="h2 mb-1">Usuarios</h1><p class="text-body-secondary mb-0">Registra cuentas y consulta sus accesos.</p></div>
        @if ($actor->hasPermission('users.create'))
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#user-new">Nuevo usuario</button>
        @endif
    </header>
    @include('access.feedback')
    @include('shared.date-filter', ['url' => route('access.users'), 'label' => 'Fecha de registro'])
    <div class="card border-0 shadow-sm mb-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Cuenta</th><th>Estado</th><th>Rol</th><th>Sedes asignadas</th><th>Opciones</th></tr></thead>
                <tbody>
                    @foreach ($users as $account)
                        @php($editable = !$account->is_system_admin && !$account->is($actor) && collect($account->permissions())->every(fn ($permission) => $actor->hasPermission($permission)))
                        <tr>
                            <th scope="row">{{ $account->name }}<div class="small fw-normal text-body-secondary">{{ $account->username ? $account->username.' · ' : '' }}{{ $account->email }}</div></th>
                            <td><span class="badge {{ $account->is_enabled ? 'text-bg-success' : 'text-bg-danger' }}">{{ $account->is_enabled ? 'Habilitado' : 'Deshabilitado' }}</span></td>
                            <td>
                                @if ($account->is_system_admin)
                                    <span class="badge text-bg-primary">Administrador del sistema</span>
                                @elseif ($account->role)
                                    {{ $account->role->name }}
                                @else
                                    <span class="badge text-bg-light border">Pendiente de accesos</span>
                                @endif
                            </td>
                            <td>
                                @if($account->is_system_admin)
                                    <span class="badge text-bg-info"><i class="fa-solid fa-globe me-1" aria-hidden="true"></i>Todas las sedes</span>
                                    <small class="d-block text-body-secondary mt-1">Acceso global; no requiere asignación individual.</small>
                                @else
                                    @forelse ($account->sites as $site)
                                        <div>{{ $site->name }} <small class="text-body-secondary">· {{ $site->company->legal_name }}</small></div>
                                    @empty
                                        <span class="text-body-secondary">Sin asignar</span>
                                    @endforelse
                                @endif
                            </td>
                            <td>
                                @if ($account->is_system_admin)
                                    <span class="small text-body-secondary"><i class="fa-solid fa-lock me-1" aria-hidden="true"></i>Acceso administrativo protegido</span>
                                    @if($account->is($actor))
                                        <div class="mt-2"><a class="btn btn-sm btn-primary" href="{{ route('work-site.show') }}"><i class="fa-solid fa-location-dot me-1" aria-hidden="true"></i>Seleccionar sede de trabajo</a></div>
                                    @endif
                                @elseif ($account->is($actor))
                                    <span class="small text-body-secondary">Tu cuenta</span>
                                @elseif ($editable && $actor->hasAnyPermission('users.edit', 'users.assign', 'users.delete', 'users.status'))
                                    <div class="d-flex flex-wrap gap-2">
                                        @if ($actor->hasPermission('users.edit'))
                                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#user-{{ $account->id }}">Editar datos</button>
                                        @endif
                                        @if ($actor->hasPermission('users.assign'))
                                            <a class="btn btn-sm btn-primary" href="{{ route('access.assignment', $account) }}">Asignar accesos</a>
                                        @endif
                                        @if ($actor->hasPermission('users.status'))
                                            @php($statusAction = $account->is_enabled ? 'Deshabilitar' : 'Habilitar')
                                            <form method="POST" action="{{ route('access.users.status', $account) }}"
                                                data-confirm-action="¿{{ $statusAction }} esta cuenta?" data-confirm-label="{{ $statusAction }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="enabled" value="{{ $account->is_enabled ? '0' : '1' }}">
                                                <button type="submit" class="btn btn-sm {{ $account->is_enabled ? 'btn-outline-secondary' : 'btn-outline-success' }}">{{ $statusAction }}</button>
                                            </form>
                                        @endif
                                        @if ($actor->hasPermission('users.delete'))
                                            <form method="POST" action="{{ route('access.users.destroy', $account) }}" data-confirm-action="¿Dar de baja esta cuenta?">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" type="submit">Dar de baja</button>
                                            </form>
                                        @endif
                                    </div>
                                @else
                                    @unless ($actor->canManageMedicalStampOf($account))
                                        <span class="small text-body-secondary">Sin opciones disponibles</span>
                                    @endunless
                                @endif
                                @if ($actor->canManageMedicalStampOf($account))
                                    <div class="mt-2">
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#stamp-{{ $account->id }}">
                                            <i class="fa-solid fa-stamp me-1" aria-hidden="true"></i>{{ $account->medical_stamp_path ? 'Cambiar sello' : 'Subir sello médico' }}
                                        </button>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    {{ $users->links('pagination::bootstrap-5') }}

    @if ($actor->hasPermission('users.create'))
        @include('access.user-modal', ['account' => null])
    @endif
    @foreach ($users as $account)
        @if ($actor->canManageMedicalStampOf($account))
            @include('access.stamp-modal')
        @endif
        @if ($actor->hasPermission('users.edit') && !$account->is_system_admin && !$account->is($actor) && collect($account->permissions())->every(fn ($permission) => $actor->hasPermission($permission)))
            @include('access.user-modal')
        @endif
    @endforeach
</div>
@endsection
