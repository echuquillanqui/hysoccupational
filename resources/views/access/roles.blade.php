@extends('layouts.app')

@section('content')
<div class="container">
    <header class="mb-4">
        <h1 class="h2 fw-bold">Roles y permisos</h1>
        <p class="text-body-secondary mb-0">Configura qué acciones puede realizar cada rol.</p>
    </header>
    @include('access.feedback')
    @php
        $user = auth()->user();
        $canSave = $selected
            ? $user->hasPermission('roles.edit') && ($user->is_system_admin || $user->role_id !== $selected->id)
                && collect($selected->permissions)->every(fn ($key) => $user->hasPermission($key))
            : $user->hasPermission('roles.create');
        $assignable = array_values(array_filter(\App\Models\Role::permissionKeys(), fn ($key) => $user->hasPermission($key)));
        $canDelete = $selected && $user->hasPermission('roles.delete')
            && collect($selected->permissions)->every(fn ($key) => $user->hasPermission($key));
        $initial = old('name') !== null ? old('permissions', []) : ($selected?->permissions ?? []);
    @endphp
    <div class="row g-3">
        <div class="col-xl-3">
            <div class="list-group shadow-sm">
                @if ($user->hasPermission('roles.create'))
                    <a class="list-group-item list-group-item-action {{ !$selected ? 'active' : '' }}" href="{{ route('roles.index') }}">
                        <i class="fa-solid fa-plus me-1" aria-hidden="true"></i> Nuevo rol
                    </a>
                @endif
                @foreach ($roles as $role)
                    <a class="list-group-item list-group-item-action {{ $selected?->is($role) ? 'active' : '' }}"
                        href="{{ route('roles.index', ['role' => $role->id]) }}">{{ $role->name }}</a>
                @endforeach
            </div>
        </div>
        <div class="col-xl-9">
            <form class="card border-0 shadow-sm" method="POST"
                action="{{ $selected ? route('roles.update', $selected) : route('roles.store') }}"
                x-data="{
                    permissions: @js(array_values((array) $initial)),
                    assignable: @js($assignable),
                    allChecked(keys) { return keys.length > 0 && keys.every(key => this.permissions.includes(key)) },
                    partiallyChecked(keys) { return !this.allChecked(keys) && keys.some(key => this.permissions.includes(key)) },
                    setChecked(keys, checked) {
                        this.permissions = checked
                            ? [...new Set([...this.permissions, ...keys])]
                            : this.permissions.filter(key => !keys.includes(key))
                    }
                }">
                @csrf
                @if ($selected) @method('PUT') @endif
                <div class="card-body">
                    <label class="form-label fw-semibold" for="name">Nombre del rol</label>
                    <input id="name" name="name" class="form-control mb-3" required maxlength="100"
                        value="{{ old('name', $selected?->name) }}" @readonly(!$canSave)>
                    <div class="d-flex justify-content-between gap-2 align-items-center mb-2">
                        <h2 class="h5 mb-0">Matriz de permisos</h2>
                        <span class="badge text-bg-info" x-text="permissions.length + ' seleccionados'" aria-live="polite"></span>
                    </div>
                    @if ($canSave && $assignable)
                        <label class="d-inline-flex gap-2 align-items-center bg-primary-subtle rounded px-3 py-2 mb-3 fw-semibold">
                            <input type="checkbox" class="form-check-input m-0"
                                :checked="allChecked(assignable)" x-effect="$el.indeterminate = partiallyChecked(assignable)"
                                @change="setChecked(assignable, $event.target.checked)">
                            Asignar todos los permisos
                        </label>
                    @endif
                    <div class="table-responsive">
                        @php($columns = ['view' => 'Ver', 'create' => 'Crear', 'edit' => 'Editar', 'delete' => 'Eliminar', 'cancel' => 'Anular', 'export' => 'Exportar', 'assign' => 'Asignar', 'status' => 'Cambiar estado', 'movement' => 'Mover stock', 'request' => 'Solicitar', 'stamp' => 'Gestionar sello', 'dispense' => 'Confirmar entrega', 'reverse' => 'Revertir', 'approve' => 'Aprobar', 'valuation' => 'Valorizar'])
                        <table class="table table-bordered align-middle mb-0">
                            <thead class="table-primary">
                                <tr>
                                    <th scope="col">Módulo</th>
                                    @foreach ($columns as $label)
                                        <th scope="col" class="text-center">{{ $label }}</th>
                                    @endforeach
                                    <th scope="col" class="text-center">Todos</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach (\App\Models\Role::MATRIX as $module => $actions)
                                    @php($rowKeys = array_values(array_intersect($actions, $assignable)))
                                    <tr>
                                        <th scope="row">{{ $module }}</th>
                                        @foreach ($columns as $action => $label)
                                            @php($permission = $actions[$action] ?? null)
                                            <td class="text-center p-0">
                                                @if ($permission)
                                                    <label class="permission-cell m-0" :class="{ 'is-selected': permissions.includes(@js($permission)) }">
                                                        <input type="checkbox" name="permissions[]" value="{{ $permission }}"
                                                            class="form-check-input m-0" x-model="permissions"
                                                            aria-label="{{ $module }}: {{ $label }}"
                                                            @checked(in_array($permission, (array) $initial, true)) @disabled(!$canSave || !in_array($permission, $assignable, true))>
                                                    </label>
                                                @else
                                                    <span class="text-body-tertiary" aria-label="No aplica">—</span>
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="text-center p-0 bg-primary-subtle">
                                            @if ($canSave && $rowKeys)
                                                <label class="permission-cell m-0" x-data="{ keys: @js($rowKeys) }">
                                                    <input type="checkbox" class="form-check-input m-0"
                                                        aria-label="Todos los permisos de {{ $module }}"
                                                        :checked="allChecked(keys)" x-effect="$el.indeterminate = partiallyChecked(keys)"
                                                        @change="setChecked(keys, $event.target.checked)">
                                                </label>
                                            @else
                                                <span class="text-body-tertiary">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="small text-body-secondary mt-2 mb-0">
                        Las casillas corresponden a funciones implementadas y pueden asignarse. El guion indica que esa acción no existe o no aplica al módulo; no es un permiso bloqueado.
                    </p>
                </div>
                @if ($canSave || $canDelete)
                    <div class="card-footer bg-white d-flex flex-wrap align-items-center gap-2">
                        @if ($canDelete)
                            <button type="submit" class="btn btn-outline-danger" form="delete-role-form">Eliminar rol</button>
                        @endif
                        @if ($canSave)
                            <button class="btn btn-primary ms-auto" type="submit"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i> Guardar rol</button>
                        @endif
                    </div>
                @endif
            </form>
            @if ($canDelete)
                <form id="delete-role-form" method="POST" action="{{ route('roles.destroy', $selected) }}" hidden
                    data-confirm-action="¿Eliminar este rol?">
                    @csrf
                    @method('DELETE')
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
