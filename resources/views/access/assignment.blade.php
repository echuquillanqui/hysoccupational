@extends('layouts.app')

@section('content')
<div class="container configuration-page">
    @php
        $roleId = (string) old('role_id', $errors->any() ? '' : $account->role_id);
        $siteIds = $errors->any() ? (array) old('sites', []) : $account->sites->modelKeys();
    @endphp
    <header class="configuration-header mb-4">
        <div class="configuration-heading">
            <a class="configuration-back" href="{{ route('access.users') }}"><i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Usuarios</a>
            <h1 class="mb-1">Asignar accesos</h1>
            <p class="mb-0">{{ $account->name }} · {{ $account->email }}</p>
        </div>
    </header>
    @include('access.feedback')
    <form method="POST" action="{{ route('access.assign', $account) }}">
        @csrf
        @method('PATCH')
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <label class="form-label fw-semibold" for="assignment-role">Rol del usuario</label>
                <select class="form-select" name="role_id" id="assignment-role">
                    <option value="">Sin rol asignado</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" @selected($roleId === (string) $role->id)>{{ $role->name }}</option>
                    @endforeach
                </select>
                <p class="form-text mb-0">El usuario recibe los permisos del rol seleccionado. Se configuran en Roles y permisos.</p>
            </div>
        </div>
        <section class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h5">Sedes asignadas</h2>
                <div class="row g-3">
                    @forelse ($companies as $company)
                        <fieldset class="col-sm-6 col-lg-4">
                            <legend class="fs-6 fw-semibold">{{ $company->legal_name }}</legend>
                            @forelse ($company->sites as $site)
                                <label class="form-check">
                                    <input class="form-check-input" type="checkbox" name="sites[]" value="{{ $site->id }}"
                                        @checked(in_array((string) $site->id, array_map('strval', $siteIds), true))>
                                    {{ $site->name }}
                                </label>
                            @empty
                                <span class="text-body-secondary">Sin sedes registradas.</span>
                            @endforelse
                        </fieldset>
                    @empty
                        <p class="text-body-secondary mb-0">Todavía no hay empresas con sedes para asignar.</p>
                    @endforelse
                </div>
            </div>
        </section>
        <button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i> Guardar accesos</button>
    </form>
</div>
@endsection
