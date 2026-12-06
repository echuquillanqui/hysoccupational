<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión | Clínicas H&amp;S</title>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body>
    <main class="login-shell row g-0">
        <section class="login-brand col-lg-6 d-flex align-items-center justify-content-center px-4 px-sm-5 py-5" aria-labelledby="brand-title">
            <div class="login-brand-inner">
                <div class="d-inline-block bg-white rounded-3 p-3 mb-4">
                    <img src="{{ asset('images/clinicas-hs.png') }}" alt="Clínicas H&amp;S" width="270" height="111">
                </div>
                <div class="login-brand-rule rounded-pill mb-3" aria-hidden="true"></div>
                <p id="brand-title" class="display-5 fw-bold lh-sm mb-3">Salud ocupacional</p>
                <p class="login-brand-description fs-5 mb-0">Gestiona la atención de los trabajadores en tus empresas y sedes.</p>
            </div>
        </section>

        <section class="col-lg-6 d-flex align-items-center justify-content-center px-4 px-sm-5 py-5" aria-labelledby="login-title">
            <div class="login-form-inner">
                <h1 id="login-title" class="display-6 fw-bold mb-2">Iniciar sesión</h1>
                <p class="text-body-secondary mb-4">Ingresa con tu cuenta para acceder al CRM.</p>

                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="identity" class="form-label fw-semibold">Usuario o correo electrónico</label>
                        <input id="identity" type="text" name="identity" value="{{ old('identity') }}"
                            class="form-control form-control-lg @error('identity') is-invalid @enderror"
                            required autocomplete="username" placeholder="usuario o nombre@empresa.com"
                            @error('identity') aria-invalid="true" aria-describedby="identity-error" @enderror>
                        @error('identity')
                            <div id="identity-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3" x-data="{ visible: false }">
                        <label for="password" class="form-label fw-semibold">Contraseña</label>
                        <div class="input-group input-group-lg has-validation">
                            <input id="password" type="password" :type="visible ? 'text' : 'password'" name="password"
                                class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password"
                                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                            <button type="button" class="btn btn-outline-primary" aria-controls="password"
                                @click="visible = !visible" x-text="visible ? 'Ocultar' : 'Mostrar'">Mostrar</button>
                            @error('password')
                                <div id="password-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                        <label class="form-check form-switch d-inline-flex align-items-center gap-2 py-2 mb-0" for="remember">
                            <input class="form-check-input mt-0" type="checkbox" role="switch" name="remember"
                                id="remember" value="1" @checked(old('remember') === '1')>
                            Recordarme
                        </label>
                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}" class="fw-semibold">¿Olvidaste tu contraseña?</a>
                        @endif
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100 fw-semibold">Ingresar</button>
                </form>

                @if (Route::has('register'))
                    <p class="text-center text-body-secondary mt-4 mb-0">
                        ¿Aún no tienes cuenta? <a class="fw-semibold" href="{{ route('register') }}">Regístrate</a>
                    </p>
                @endif
            </div>
        </section>
    </main>
</body>
</html>
