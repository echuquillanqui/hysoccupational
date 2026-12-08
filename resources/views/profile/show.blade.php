@extends('layouts.app')

@section('content')
<div class="container">
    <header class="configuration-header mb-4">
        <div class="configuration-heading"><h1 class="mb-1">Mi perfil</h1><p class="mb-0">Administra la seguridad y los datos profesionales de tu cuenta.</p></div>
    </header>
    @include('access.feedback')
    <div class="row g-4">
        <div class="col-lg-4">
            <section class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <span class="crm-user-avatar mx-auto mb-3" style="width:4.5rem;height:4.5rem;font-size:1.5rem">{{ mb_strtoupper(mb_substr($account->name, 0, 1)) }}</span>
                    <h2 class="h5 mb-1">{{ $account->name }}</h2>
                    <p class="text-body-secondary mb-3">{{ $account->role?->name ?? 'Sin rol asignado' }}</p>
                    <dl class="text-start mb-0">
                        <dt class="small text-body-secondary">Usuario</dt><dd>{{ $account->username }}</dd>
                        <dt class="small text-body-secondary">Correo</dt><dd class="text-break mb-0">{{ $account->email }}</dd>
                    </dl>
                </div>
            </section>
        </div>
        <div class="col-lg-8 d-grid gap-4">
            <section class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h5">Cambiar contraseña</h2>
                    <p class="text-body-secondary">Usa al menos 8 caracteres y confirma la nueva contraseña.</p>
                    <form method="POST" action="{{ route('profile.password.update') }}" class="row g-3">@csrf @method('PUT')
                        <div class="col-12"><label class="form-label" for="current-password">Contraseña actual</label><input id="current-password" type="password" name="current_password" autocomplete="current-password" required class="form-control @error('current_password', 'password') is-invalid @enderror">@error('current_password', 'password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="col-md-6"><label class="form-label" for="new-password">Nueva contraseña</label><input id="new-password" type="password" name="password" autocomplete="new-password" minlength="8" required class="form-control @error('password', 'password') is-invalid @enderror">@error('password', 'password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="col-md-6"><label class="form-label" for="password-confirmation">Confirmar contraseña</label><input id="password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required class="form-control"></div>
                        <div class="col-12 text-end"><button class="btn btn-primary" type="submit"><i class="fa-solid fa-key me-1"></i> Actualizar contraseña</button></div>
                    </form>
                </div>
            </section>
            @if ($account->canUseOwnMedicalStamp())
                <section class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5">Sello profesional</h2>
                        <p class="text-body-secondary">Disponible para personal médico y de enfermería. Se utilizará en los documentos clínicos que correspondan.</p>
                        @if ($account->medical_stamp_path)<img class="d-block border rounded bg-white p-2 mb-3" style="max-width:16rem;max-height:9rem" src="{{ route('profile.stamp.show', ['v' => $account->updated_at?->timestamp]) }}" alt="Sello profesional actual">@endif
                        <form method="POST" enctype="multipart/form-data" action="{{ route('profile.stamp.store') }}" class="row g-3">@csrf
                            <div class="col-md-8"><label class="form-label" for="profile-stamp">Imagen del sello</label><input id="profile-stamp" type="file" name="stamp" accept="image/png,image/jpeg,image/webp" required class="form-control @error('stamp', 'profileStamp') is-invalid @enderror"><div class="form-text">PNG, JPG o WebP, máximo 2 MB.</div>@error('stamp', 'profileStamp')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                            <div class="col-md-4 d-flex align-items-end"><button class="btn btn-primary w-100" type="submit"><i class="fa-solid fa-stamp me-1"></i> Guardar sello</button></div>
                        </form>
                    </div>
                </section>
            @endif
        </div>
    </div>
</div>
@endsection
