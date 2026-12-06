@extends('layouts.app')

@section('content')
<div class="container configuration-page">
    @php
        $actor = auth()->user();
        $companyFields = [
            ['ruc', 'RUC', 'text', 11, true], ['legal_name', 'Razón social', 'text', 180, true],
            ['trade_name', 'Nombre comercial', 'text', 180, false], ['address', 'Dirección fiscal', 'text', 250, false],
            ['email', 'Correo de contacto', 'email', 180, false], ['phone', 'Teléfono', 'tel', 30, false],
        ];
        $siteFields = [
            ['name', 'Nombre de la sede', 'text', 150, true], ['address', 'Dirección', 'text', 250, false],
            ['phone', 'Teléfono', 'tel', 30, false],
        ];
    @endphp
    <header class="configuration-header mb-4">
        <div class="configuration-heading">
            @if ($selected)
                <a class="configuration-back" href="{{ route('configuration.index') }}"><i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Empresas</a>
                @if ($selected->logo_path)
                    <img class="object-fit-contain bg-white rounded p-1 mb-2" src="{{ route('configuration.companies.logo', $selected) }}" alt="" width="84" height="48">
                @endif
                <h1 class="mb-1">Sedes de {{ $selected->legal_name }}</h1>
                <p class="mb-0">RUC {{ $selected->ruc }}</p>
            @else
                <h1 class="mb-1">Empresas</h1>
                <p class="mb-0">Administra las empresas y sedes del CRM.</p>
            @endif
        </div>
        @if ($actor->hasPermission('configuration.create'))
            <button class="btn btn-info configuration-create" type="button" data-bs-toggle="modal" data-bs-target="{{ $selected ? '#site' : '#company' }}">
                <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>{{ $selected ? 'Agregar sede' : 'Nueva empresa' }}
            </button>
        @endif
    </header>

    @include('access.feedback')
    @include('shared.date-filter', ['url' => route('configuration.index'), 'label' => 'Fecha de registro', 'preserve' => ['company' => $selected?->id]])
    <section class="configuration-directory mb-3" aria-labelledby="directory-title">
        <div class="configuration-directory-header">
            <h2 id="directory-title" class="h5 mb-0">{{ $selected ? 'Sedes registradas' : 'Directorio de empresas' }}</h2>
            <span class="configuration-count">{{ $selected ? $selected->sites->count() : $companies->total() }}</span>
        </div>
        <div>
            @if ($selected)
                <table class="table configuration-table align-middle mb-0" role="table">
                    <thead class="table-light"><tr><th scope="col">Sede</th><th scope="col">Dirección</th><th scope="col">Teléfono</th><th scope="col">Opciones</th></tr></thead>
                    <tbody>
                        @forelse ($selected->sites as $site)
                            <tr>
                                <th scope="row"><span class="configuration-record"><i class="fa-solid fa-location-dot" aria-hidden="true"></i><span>{{ $site->name }}</span></span></th>
                                <td><span class="configuration-mobile-label" aria-hidden="true">Dirección</span>{{ $site->address ?: '—' }}</td>
                                <td><span class="configuration-mobile-label" aria-hidden="true">Teléfono</span>{{ $site->phone ?: '—' }}</td>
                                <td class="configuration-row-actions">@include('configuration.actions', [
                                    'id' => 'site'.$site->id, 'label' => 'sede',
                                    'url' => route('configuration.sites.destroy', [$selected, $site]),
                                ])</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="configuration-empty">Esta empresa todavía no tiene sedes.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @else
                <table class="table configuration-table align-middle mb-0" role="table">
                    <thead class="table-light"><tr><th scope="col">Razón social</th><th scope="col">RUC</th><th scope="col">Sedes</th><th scope="col">Opciones</th></tr></thead>
                    <tbody>
                        @forelse ($companies as $company)
                            <tr>
                                <th scope="row">
                                    <span class="configuration-record">
                                        @if ($company->logo_path)
                                            <img class="object-fit-contain border rounded" src="{{ route('configuration.companies.logo', $company) }}" alt="" width="32" height="32" loading="lazy">
                                        @else
                                            <i class="fa-solid fa-building" aria-hidden="true"></i>
                                        @endif
                                        <span>{{ $company->legal_name }}</span>
                                    </span>
                                </th>
                                <td><span class="configuration-mobile-label" aria-hidden="true">RUC</span>{{ $company->ruc }}</td>
                                <td><span class="configuration-mobile-label" aria-hidden="true">Sedes</span><span class="configuration-count">{{ $company->sites_count }}</span></td>
                                <td class="configuration-row-actions">@include('configuration.actions', [
                                    'id' => 'company'.$company->id, 'label' => 'empresa',
                                    'sitesUrl' => route('configuration.index', ['company' => $company->id]),
                                    'url' => route('configuration.companies.destroy', $company),
                                ])</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="configuration-empty">Todavía no hay empresas registradas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>
    </section>

    @if (!$selected)
        {{ $companies->links('pagination::bootstrap-5') }}
    @endif

    @if ($actor->hasPermission('configuration.create'))
        @include('configuration.form-modal', [
            'bag' => $selected ? 'site' : 'company',
            'label' => $selected ? 'sede' : 'empresa',
            'fields' => $selected ? $siteFields : $companyFields,
            'url' => $selected ? route('configuration.sites.store', $selected) : route('configuration.companies.store'),
            'editing' => false,
        ])
    @endif

    @if ($actor->hasPermission('configuration.edit'))
        @foreach ($selected ? $selected->sites : $companies as $record)
            @include('configuration.form-modal', [
                'bag' => ($selected ? 'site' : 'company').$record->id,
                'label' => $selected ? 'sede' : 'empresa',
                'fields' => $selected ? $siteFields : $companyFields,
                'url' => $selected ? route('configuration.sites.update', [$selected, $record]) : route('configuration.companies.update', $record),
                'editing' => true,
            ])
        @endforeach
    @endif
</div>
@endsection
