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
        $columns = ['view' => 'Ver', 'create' => 'Crear', 'edit' => 'Editar', 'delete' => 'Eliminar', 'cancel' => 'Anular', 'export' => 'Exportar', 'assign' => 'Asignar', 'status' => 'Cambiar estado', 'movement_entry' => 'Entrada manual', 'movement_exit' => 'Salida manual', 'receipt' => 'Recepcionar solicitudes', 'dispatch' => 'Atender y despachar', 'movement' => 'Implementar botiquines', 'request' => 'Crear solicitudes', 'stamp' => 'Gestionar sello', 'dispense' => 'Confirmar entrega', 'reverse' => 'Revertir', 'approve' => 'Aprobar', 'valuation' => 'Valorizar'];
        $moduleIcons = ['Panel gerencial' => 'fa-chart-column', 'Roles y permisos' => 'fa-user-shield', 'Usuarios' => 'fa-users', 'Configuración empresarial' => 'fa-building', 'Logística' => 'fa-boxes-stacked', 'Pacientes' => 'fa-hospital-user', 'Órdenes de atención' => 'fa-file-medical', 'Medicina e historia clínica' => 'fa-stethoscope', 'Contratistas' => 'fa-helmet-safety', 'Farmacia' => 'fa-pills', 'Autorizaciones' => 'fa-shield-halved', 'Valorización de atenciones' => 'fa-coins'];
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
            permissions: @js(array_values((array) $initial)), assignable: @js($assignable), activeModule: @js(array_key_first(\App\Models\Role::MATRIX)),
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
            <div class="row g-3">
                <div class="col-lg-4 col-xl-3"><div class="list-group shadow-sm" role="tablist" aria-label="Módulos del sistema">
                    @foreach (\App\Models\Role::MATRIX as $module => $actions)
                        <button type="button" class="list-group-item list-group-item-action d-flex align-items-center gap-2" :class="{ active: activeModule === @js($module) }" @click="activeModule = @js($module)" role="tab" :aria-selected="activeModule === @js($module)"><i class="fa-solid {{ $moduleIcons[$module] ?? 'fa-folder' }} fa-fw"></i><span>{{ $module }}</span><span class="badge rounded-pill ms-auto" :class="activeModule === @js($module) ? 'text-bg-light' : 'text-bg-secondary'" x-text="@js(array_values($actions)).filter(key => permissions.includes(key)).length"></span></button>
                    @endforeach
                </div></div>
                <div class="col-lg-8 col-xl-9">
                    @foreach (\App\Models\Role::MATRIX as $module => $actions)
                        @php($moduleKeys = array_values(array_intersect($actions, $assignable)))
                        <section class="border rounded overflow-hidden" x-show="activeModule === @js($module)" x-cloak role="tabpanel">
                            <div class="bg-primary-subtle border-bottom p-3 d-flex flex-wrap justify-content-between align-items-center gap-2"><div><h3 class="h5 mb-1"><i class="fa-solid {{ $moduleIcons[$module] ?? 'fa-folder' }} me-2"></i>{{ $module }}</h3><p class="small text-body-secondary mb-0">Selecciona únicamente las acciones que podrá realizar este rol.</p></div>
                                @if($moduleKeys)<label class="d-flex align-items-center gap-2 fw-semibold" x-data="{ keys: @js($moduleKeys) }"><input type="checkbox" class="form-check-input m-0" :checked="allChecked(keys)" x-effect="$el.indeterminate = partiallyChecked(keys)" @change="setChecked(keys, $event.target.checked)">Todo el módulo</label>@endif
                            </div>
                            <div class="row row-cols-1 row-cols-xl-2 g-0">
                                @foreach($actions as $action => $permission)
                                    <label class="col d-flex align-items-center justify-content-between gap-3 p-3 border-bottom border-end" :class="{ 'bg-success-subtle': permissions.includes(@js($permission)) }"><span><strong>{{ $columns[$action] ?? ucfirst($action) }}</strong><small class="d-block text-body-secondary">{{ $permission }}</small></span><input type="checkbox" name="permissions[]" value="{{ $permission }}" class="form-check-input flex-shrink-0" x-model="permissions" @checked(in_array($permission, (array) $initial, true)) @disabled(!in_array($permission, $assignable, true))></label>
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>
            </div>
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
