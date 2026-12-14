@extends('layouts.app')

@section('content')
<div class="container">
    @php
        $user = auth()->user();
        $editing = (bool) $role;
        $canSave = $editing ? $user->hasPermission('roles.edit') : $user->hasPermission('roles.create');
        $assignable = array_values(array_filter(\App\Models\Role::permissionKeys(), fn ($key) => $user->hasPermission($key)));
        $canDelete = $editing && $user->hasPermission('roles.delete') && collect($role->permissions)->every(fn ($key) => $user->hasPermission($key));
        $initial = old('name') !== null ? old('permissions', []) : ($role?->permissions ?? []);
        $columns = ['view' => 'Ver', 'create' => 'Crear', 'edit' => 'Editar', 'delete' => 'Eliminar', 'cancel' => 'Anular', 'export' => 'Exportar', 'assign' => 'Asignar', 'status' => 'Cambiar estado', 'movement_entry' => 'Entrada manual', 'movement_exit' => 'Salida manual', 'movement' => 'Recepcionar / botiquines', 'request' => 'Solicitar', 'stamp' => 'Gestionar sello', 'dispense' => 'Confirmar entrega', 'reverse' => 'Revertir', 'approve' => 'Aprobar', 'valuation' => 'Valorizar'];
    @endphp
    <header class="configuration-header mb-4">
        <div class="configuration-heading">
            <a class="small text-decoration-none" href="{{ route('roles.index') }}"><i class="fa-solid fa-arrow-left me-1"></i>Volver a roles</a>
            <h1 class="mb-1 mt-2">{{ $editing ? 'Editar rol' : 'Nuevo rol' }}</h1>
            <p class="mb-0">{{ $editing ? 'Actualiza el nombre y los permisos de '.$role->name.'.' : 'Define el nombre y los accesos del nuevo rol.' }}</p>
        </div>
    </header>
    @include('access.feedback')
    <form class="card border-0 shadow-sm" method="POST" action="{{ $editing ? route('roles.update', $role) : route('roles.store') }}"
        x-data="{
            permissions: @js(array_values((array) $initial)), assignable: @js($assignable),
            allChecked(keys) { return keys.length > 0 && keys.every(key => this.permissions.includes(key)) },
            partiallyChecked(keys) { return !this.allChecked(keys) && keys.some(key => this.permissions.includes(key)) },
            setChecked(keys, checked) { this.permissions = checked ? [...new Set([...this.permissions, ...keys])] : this.permissions.filter(key => !keys.includes(key)) }
        }">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="card-body">
            <label class="form-label fw-semibold" for="name">Nombre del rol</label>
            <input id="name" name="name" class="form-control mb-4" required maxlength="100" value="{{ old('name', $role?->name) }}">
            <div class="d-flex justify-content-between gap-2 align-items-center mb-2">
                <h2 class="h5 mb-0">Matriz de permisos</h2>
                <span class="badge text-bg-info" x-text="permissions.length + ' seleccionados" aria-live="polite"></span>
            </div>
            @if ($assignable)
                <label class="d-inline-flex gap-2 align-items-center bg-primary-subtle rounded px-3 py-2 mb-3 fw-semibold">
                    <input type="checkbox" class="form-check-input m-0" :checked="allChecked(assignable)"
                        x-effect="$el.indeterminate = partiallyChecked(assignable)" @change="setChecked(assignable, $event.target.checked)">
                    Asignar todos los permisos
                </label>
            @endif
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-primary"><tr><th>Módulo</th>@foreach ($columns as $label)<th class="text-center">{{ $label }}</th>@endforeach<th class="text-center">Todos</th></tr></thead>
                    <tbody>
                        @foreach (\App\Models\Role::MATRIX as $module => $actions)
                            @php($rowKeys = array_values(array_intersect($actions, $assignable)))
                            <tr><th scope="row">{{ $module }}</th>
                                @foreach ($columns as $action => $label)
                                    @php($permission = $actions[$action] ?? null)
                                    <td class="text-center p-0">
                                        @if ($permission)
                                            <label class="permission-cell m-0" :class="{ 'is-selected': permissions.includes(@js($permission)) }">
                                                <input type="checkbox" name="permissions[]" value="{{ $permission }}" class="form-check-input m-0" x-model="permissions"
                                                    aria-label="{{ $module }}: {{ $label }}" @checked(in_array($permission, (array) $initial, true))
                                                    @disabled(!in_array($permission, $assignable, true))>
                                            </label>
                                        @else<span class="text-body-tertiary" aria-label="No aplica">—</span>@endif
                                    </td>
                                @endforeach
                                <td class="text-center p-0 bg-primary-subtle">
                                    @if ($rowKeys)
                                        <label class="permission-cell m-0" x-data="{ keys: @js($rowKeys) }"><input type="checkbox" class="form-check-input m-0"
                                            aria-label="Todos los permisos de {{ $module }}" :checked="allChecked(keys)"
                                            x-effect="$el.indeterminate = partiallyChecked(keys)" @change="setChecked(keys, $event.target.checked)"></label>
                                    @else<span class="text-body-tertiary">—</span>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="small text-body-secondary mt-2 mb-0">El guion indica que esa acción no existe o no aplica al módulo.</p>
        </div>
        <div class="card-footer bg-body d-flex flex-wrap align-items-center gap-2">
            @if ($canDelete)<button type="submit" class="btn btn-outline-danger" form="delete-role-form">Eliminar rol</button>@endif
            <a class="btn btn-outline-secondary ms-auto" href="{{ route('roles.index') }}">Cancelar</a>
            @if ($canSave)<button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i> Guardar rol</button>@endif
        </div>
    </form>
    @if ($canDelete)
        <form id="delete-role-form" method="POST" action="{{ route('roles.destroy', $role) }}" hidden data-confirm-action="¿Eliminar este rol?">@csrf @method('DELETE')</form>
    @endif
</div>
@endsection
