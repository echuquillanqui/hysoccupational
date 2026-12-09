@include('shared.date-filter', [
    'url' => route('logistics.index'), 'preserve' => ['site' => $site->id, 'tab' => 'botiquines', 'botiquin_view' => 'historial'],
    'label' => 'Fecha de implementación',
])
<section class="card border-0 shadow-sm mb-3">
    <div class="card-header"><h2 class="h5 mb-0">Historial de implementaciones</h2></div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Código</th><th>Fecha</th><th>Contrata</th><th>Materiales</th><th>Unidades</th>@if($canValueStock)<th>Total</th>@endif<th>Responsable</th></tr></thead>
            <tbody>
                @forelse($rows as $implementation)
                    <tr>
                        <th scope="row">{{ sprintf('IMP-%06d', $implementation->id) }}</th>
                        <td>{{ \Illuminate\Support\Carbon::parse($implementation->implemented_on)->format('d/m/Y') }}</td>
                        <td>{{ $implementation->contractor }}</td>
                        <td style="min-width:20rem">
                            @foreach($implementation->items as $item)<div>{{ $item->description }} <span class="text-body-secondary">({{ $item->presentation }})</span> × {{ $item->quantity }}</div>@endforeach
                            @if($implementation->notes)<small class="d-block mt-1 text-body-secondary">{{ $implementation->notes }}</small>@endif
                        </td>
                        <td>{{ $implementation->total_units }}</td>
                        @if($canValueStock)<td class="text-nowrap">S/ {{ number_format($implementation->total_cost, 2) }}</td>@endif
                        <td>{{ $implementation->responsible }}</td>
                    </tr>
                @empty<tr><td colspan="{{ $canValueStock ? 7 : 6 }}" class="text-center text-body-secondary py-4">Todavía no se registraron implementaciones de botiquines.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
</section>
{{ $rows->links('pagination::bootstrap-5') }}
