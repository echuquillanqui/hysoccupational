<section class="configuration-directory mb-3">
    <div class="configuration-directory-header"><h2 class="h6 mb-0">Valorización de atenciones</h2></div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 small">
            <thead class="table-light"><tr><th scope="col">Orden</th><th scope="col">Paciente</th><th scope="col">Fecha</th>
                <th scope="col">Estado</th><th scope="col">Unidades entregadas netas</th><th scope="col">Valor de medicamentos</th>
            </tr></thead>
            <tbody>
                @forelse ($rows as $attention)
                    <tr>
                        <th scope="row">{{ sprintf('OA-%06d', $attention->id) }}</th>
                        <td>{{ $attention->last_names }}, {{ $attention->first_names }}
                            <small class="d-block text-body-secondary">{{ $attention->document_number }}</small></td>
                        <td class="text-nowrap">{{ \Illuminate\Support\Carbon::parse($attention->completed_at ?? $attention->created_at)->setTimezone('America/Lima')->format('d/m/Y H:i') }}</td>
                        <td><span class="badge {{ $attention->completed_at ? 'text-bg-success' : 'text-bg-warning' }}">
                            {{ $attention->completed_at ? 'Finalizada' : 'Pendiente' }}</span></td>
                        <td>{{ $attention->delivered_units ?? 0 }}</td>
                        <td class="text-nowrap">
                            {{ $attention->amount === null ? '—' : 'S/ '.number_format($attention->amount, 2) }}
                            @if ($attention->missing)
                                <small class="d-block text-body-secondary">{{ $attention->missing }} movimientos sin costo</small>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-body-secondary py-3">No hay atenciones para este filtro.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
