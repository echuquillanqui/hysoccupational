@extends('layouts.app')

@section('content')
<div class="container">
    <header class="configuration-header mb-4">
        <div class="configuration-heading">
            <h1 class="mb-1">Roles y permisos</h1>
            <p class="mb-0">Administra los roles disponibles y define sus accesos.</p>
        </div>
        @if (auth()->user()->hasPermission('roles.create'))
            <a class="btn btn-info configuration-create" href="{{ route('roles.create') }}">
                <i class="fa-solid fa-plus me-1" aria-hidden="true"></i> Nuevo rol
            </a>
        @endif
    </header>
    @include('access.feedback')
    <section class="card border-0 shadow-sm overflow-hidden">
        <div class="table-responsive">
            <table class="table configuration-table align-middle mb-0">
                <thead class="table-primary"><tr><th>Rol</th><th>Permisos asignados</th><th>Usuarios</th><th class="text-end">Acciones</th></tr></thead>
                <tbody>
                    @forelse ($roles as $role)
                        @php
                            $canEdit = auth()->user()->hasPermission('roles.edit')
                                && (auth()->user()->is_system_admin || auth()->user()->role_id !== $role->id)
                                && collect($role->permissions)->every(fn ($key) => auth()->user()->hasPermission($key));
                        @endphp
                        <tr>
                            <th scope="row"><span class="configuration-mobile-label">Rol</span>{{ $role->name }}</th>
                            <td><span class="configuration-mobile-label">Permisos</span><span class="badge text-bg-info">{{ count($role->permissions) }}</span></td>
                            <td><span class="configuration-mobile-label">Usuarios</span>{{ $role->users_count }}</td>
                            <td class="configuration-row-actions text-end">
                                @if ($canEdit)
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('roles.edit', $role) }}"><i class="fa-solid fa-pen me-1"></i> Editar permisos</a>
                                @else<span class="text-body-secondary small">Solo consulta</span>@endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="configuration-empty">No hay roles registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
