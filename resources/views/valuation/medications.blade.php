<section class="configuration-directory mb-3">
    <div class="configuration-directory-header"><h2 class="h6 mb-0">Valorización de medicamentos entregados</h2></div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 small">
            <thead class="table-light"><tr><th scope="col">Fecha</th><th scope="col">Receta</th><th scope="col">Empresa</th><th scope="col">Medicamento</th>
                <th scope="col">Movimiento</th><th scope="col">Unidades</th><th scope="col">Costo unitario</th><th scope="col">Valorización</th></tr></thead>
            <tbody>
                @forelse ($rows as $item)
                    <tr>
                        <td class="text-nowrap">{{ \Illuminate\Support\Carbon::parse($item->created_at)->setTimezone('America/Lima')->format('d/m/Y H:i') }}</td>
                        <td>{{ sprintf('RM-%06d', $item->prescription_id) }}</td>
                        <td>{{ $item->affiliation === 'kolpa' ? 'KOLPA' : ($item->contractor ?? 'Contrata sin identificar') }}</td>
                        <th scope="row">{{ $item->description }} <small class="d-block text-body-secondary fw-normal">{{ $item->presentation }} · {{ $item->code }}</small></th>
                        <td>{{ $item->type === 'entrada' ? 'Devolución' : 'Entrega' }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td class="text-nowrap">{{ $item->delivery_unit_cost === null ? 'Sin costo' : 'S/ '.number_format($item->delivery_unit_cost, 2) }}</td>
                        <td class="text-nowrap">{{ $item->delivery_value === null ? '—' : 'S/ '.number_format($item->delivery_value, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-body-secondary py-3">No hay entregas ni devoluciones para este filtro.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
