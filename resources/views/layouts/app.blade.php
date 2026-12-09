<!doctype html>
<html lang="es">
<head>
    @php
        $workSiteHeader = auth()->check() ? \App\Support\WorkSite::current(request()) : null;
        $pageArea = \App\Support\PageContext::area(request());
        $applicationName = config('app.name', 'HYS Occupational');
    @endphp
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageArea }} | {{ $applicationName }}</title>
    @if ($workSiteHeader?->company?->logo_path)
        <link rel="icon" href="{{ route('branding.favicon', ['v' => $workSiteHeader->company->updated_at?->timestamp]) }}">
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    <script>
        (() => {
            const saved = localStorage.getItem('hys-theme');
            const theme = saved === 'dark' || saved === 'light' ? saved : 'light';
            document.documentElement.dataset.bsTheme = theme;
        })();
    </script>
</head>
<body class="cork-light">
    @if (session('status'))
        <span hidden data-toast-success>{{ session('status') }}</span>
        @auth
            <noscript><p class="alert alert-success mb-0" role="status">{{ session('status') }}</p></noscript>
        @endauth
    @endif
    @if ($errors->getBags() && collect($errors->getBags())->contains(fn ($bag) => $bag->any()))
        <span hidden data-toast-warning>Revisa los datos indicados en el formulario.</span>
    @endif
@auth
    <div class="crm-shell d-flex" x-data="{
        expanded: window.innerWidth >= 992,
        theme: document.documentElement.dataset.bsTheme || 'light',
        toggleTheme() {
            this.theme = this.theme === 'dark' ? 'light' : 'dark';
            document.documentElement.dataset.bsTheme = this.theme;
            localStorage.setItem('hys-theme', this.theme);
        }
    }">
        <aside class="crm-sidebar p-2" :class="{ 'is-expanded': expanded }">
            <button type="button" class="crm-brand crm-nav-item mb-3" @click="expanded = !expanded"
                :aria-expanded="expanded.toString()" aria-controls="crm-nav" aria-label="Expandir o contraer menú" title="Menú">
                <span class="crm-brand-mark"><i class="fa-solid fa-bars" aria-hidden="true"></i></span>
                <span x-show="expanded" x-cloak class="fw-bold text-truncate">{{ $applicationName }}</span>
            </button>
            <nav id="crm-nav" class="d-grid gap-2 mb-3" aria-label="Navegación principal">
                @foreach (config('crm_modules') as $key => $module)
                    @php
                        $links = array_values(array_filter($module['links'] ?? [], fn ($link) =>
                            ($key !== 'seguridad' || auth()->user()->is_system_admin)
                            && ($link[1] === null || auth()->user()->hasAnyPermission(...(array) $link[1]))));
                        $admin = auth()->user()->is_system_admin;
                        $moduleLabel = $admin ? $module['label'] : ($module['user_label'] ?? $module['label']);
                        $active = collect($links)->contains(fn ($link) => request()->routeIs($link[0])
                            || ($link[0] === 'access.users' && request()->routeIs('access.assignment'))
                            || ($link[0] === 'clinical-history.queue' && request()->routeIs('clinical-history.*'))
                            || ($link[0] === 'equipment-support.index' && request()->routeIs('equipment-support.*'))
                            || ($link[0] === 'support.portal' && request()->routeIs('equipment-support.*') && !auth()->user()->hasPermission('equipment-support.view')))
                            || (request()->routeIs('modules.overview') && request()->route('module') === $key);
                    @endphp
                    @if ($links)
                        <div x-data="{ open: @js($active) }">
                            <button type="button" class="crm-module-button crm-nav-item {{ $active ? 'is-active' : '' }}"
                                @click="if (!expanded) { expanded = true; open = true } else { open = !open }"
                                :aria-expanded="(expanded && open).toString()" aria-controls="module-{{ $key }}"
                                aria-label="{{ $moduleLabel }}" title="{{ $moduleLabel }}">
                                <i class="fa-solid {{ $module['icon'] }}" aria-hidden="true"></i>
                                <span x-show="expanded" x-cloak class="text-wrap">{{ $moduleLabel }}</span>
                            </button>
                            <ul id="module-{{ $key }}" class="crm-subnav list-unstyled ps-2 mt-1 mb-1" x-show="expanded && open" x-cloak>
                                @foreach ($links as [$routeName, $permission, $label])
                                    @php($linkActive = request()->routeIs($routeName)
                                        || ($routeName === 'equipment-support.index' && request()->routeIs('equipment-support.*'))
                                        || ($routeName === 'support.portal' && request()->routeIs('equipment-support.*') && !auth()->user()->hasPermission('equipment-support.view')))
                                    <li><a class="crm-subnav-link {{ $linkActive ? 'is-active' : '' }}"
                                        href="{{ route($routeName) }}" @if($linkActive) aria-current="page" @endif>{{ $label }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    @elseif ($admin)
                        <a class="crm-planned-link crm-nav-item {{ $active ? 'is-active' : '' }}"
                            href="{{ route('modules.overview', $key) }}" title="{{ $module['label'] }} · Planeado" aria-label="{{ $module['label'] }} · Planeado"
                            @if($active) aria-current="page" @endif>
                            <i class="fa-solid {{ $module['icon'] }}" aria-hidden="true"></i>
                            <span x-show="expanded" x-cloak class="text-wrap">{{ $module['label'] }}</span>
                        </a>
                    @endif
                @endforeach
            </nav>
            <form action="{{ route('logout') }}" method="POST" data-confirm-logout class="mt-auto">
                @csrf
                <button type="submit" class="crm-logout crm-nav-item" title="Cerrar sesión" aria-label="Cerrar sesión">
                    <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                    <span x-show="expanded" x-cloak>Cerrar sesión</span>
                </button>
            </form>
        </aside>
        <div class="crm-main flex-grow-1">
            <header class="crm-topbar px-3 py-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    @if ($workSiteHeader)
                        <span class="crm-site-chip text-wrap"><i class="fa-solid fa-location-dot me-2 text-primary" aria-hidden="true"></i>{{ $workSiteHeader->company->legal_name }} · {{ $workSiteHeader->name }}</span>
                    @endif
                    @if (request()->attributes->get('can_change_work_site') && !request()->routeIs('work-site.*'))
                        <a class="small fw-semibold" href="{{ route('work-site.show') }}">{{ $workSiteHeader ? 'Cambiar sede' : 'Seleccionar sede' }}</a>
                    @endif
                    <button type="button" class="crm-theme-toggle" @click="toggleTheme()"
                        :aria-label="theme === 'dark' ? 'Activar modo claro' : 'Activar modo oscuro'"
                        :title="theme === 'dark' ? 'Modo claro' : 'Modo oscuro'">
                        <i class="fa-solid" :class="theme === 'dark' ? 'fa-sun' : 'fa-moon'" aria-hidden="true"></i>
                        <span class="d-none d-sm-inline" x-text="theme === 'dark' ? 'Modo claro' : 'Modo oscuro'"></span>
                    </button>
                </div>
                <a class="d-flex align-items-center gap-2 ms-auto text-decoration-none text-body" href="{{ route('profile.show') }}" title="Mi perfil">
                    <span class="crm-user-name fw-semibold">{{ auth()->user()->name }}</span>
                    <span class="crm-user-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                </a>
            </header>
            <main class="crm-content">@yield('content')</main>
        </div>
        <button class="crm-mobile-backdrop" type="button" x-show="expanded && window.innerWidth < 576" x-cloak
            @click="expanded = false" aria-label="Cerrar menú"></button>
    </div>
    @if ($workSiteHeader && auth()->user()->hasAnyPermission('authorizations.view', 'authorizations.approve', 'attention-orders.cancel', 'pharmacy.reverse'))
        @include('authorizations.floating-chat')
    @endif
    @include('support.floating-chat')
@else
    <header class="bg-white border-bottom py-2">
        <nav class="container d-flex justify-content-between">
            <a href="{{ route('login') }}">Clínicas H&amp;S</a>
            <a href="{{ route('login') }}">Iniciar sesión</a>
        </nav>
    </header>
    <main class="py-4">@yield('content')</main>
@endauth
</body>
</html>
