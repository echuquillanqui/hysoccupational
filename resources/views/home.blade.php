@extends('layouts.app')

@section('content')
<div class="container py-3">
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h2 fw-bold mb-1">Panel gerencial</h1>
            <p class="text-body-secondary mb-0">{{ $workSite ? 'Cuentas asignadas a '.$workSite->name : 'Evolución de las cuentas del CRM' }}</p>
        </div>
        <form method="GET" action="{{ route('home') }}" class="d-flex flex-wrap align-items-center gap-2">
            <label for="months">Período</label>
            <select name="months" id="months" class="form-select w-auto">
                @foreach ([3, 6, 12] as $option)
                    <option value="{{ $option }}" @selected($months === $option)>Últimos {{ $option }} meses</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-primary">Aplicar</button>
        </form>
    </header>
    @include('access.feedback')
    @include('shared.date-filter', ['url' => route('home'), 'label' => 'Fecha de alta', 'preserve' => ['months' => $months]])

    @error('months')
        <div class="alert alert-danger" role="alert">Selecciona un período de 3, 6 o 12 meses.</div>
    @enderror

    <div class="row g-3 mb-4">
        @foreach ([
            ['fa-users', 'Total de cuentas', $totalAccounts],
            ['fa-user-plus', 'Altas del período', $periodTotal],
            ['fa-calendar-days', $dates->from ? 'Altas del último mes del rango' : 'Altas del mes actual', $rows[array_key_last($rows)]['count']],
        ] as [$icon, $label, $value])
            <div class="col-sm-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <i class="fa-solid {{ $icon }} text-primary mb-2" aria-hidden="true"></i>
                        <p class="text-body-secondary mb-1">{{ $label }}</p>
                        <p class="h2 fw-bold mb-0">{{ number_format($value, 0, ',', '.') }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-3 p-lg-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                <h2 class="h5 fw-bold mb-0">Altas por mes</h2>
                @if (auth()->user()->hasPermission('dashboard.export'))
                <div class="d-flex gap-2">
                    <a class="btn btn-outline-primary" href="{{ route('home.export', ['format' => 'xlsx', 'months' => $months] + $dates->parameters()) }}">
                        <i class="fa-solid fa-file-excel me-1" aria-hidden="true"></i> Excel
                    </a>
                    <a class="btn btn-outline-primary" href="{{ route('home.export', ['format' => 'pdf', 'months' => $months] + $dates->parameters()) }}">
                        <i class="fa-solid fa-file-pdf me-1" aria-hidden="true"></i> PDF
                    </a>
                </div>
                @endif
            </div>
            <canvas data-account-chart="{{ json_encode($rows, JSON_THROW_ON_ERROR) }}" role="img"
                aria-label="Gráfico de cuentas registradas por mes"></canvas>
            <details class="mt-3">
                <summary>Ver tabla de datos</summary>
                <table class="table table-sm mt-2 mb-0">
                    <thead><tr><th scope="col">Mes</th><th scope="col">Cuentas registradas</th></tr></thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr><th scope="row">{{ $row['month'] }}</th><td>{{ $row['count'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        </div>
    </div>
</div>
@endsection
