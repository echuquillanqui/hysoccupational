<section class="configuration-directory mb-3" aria-labelledby="visit-history-heading">
    <div class="configuration-directory-header">
        <h2 id="visit-history-heading" class="h5 mb-0">Últimas 10 atenciones</h2>
        <span class="configuration-count">{{ $visits->count() }}</span>
    </div>
    <table class="table configuration-table align-middle mb-0" role="table">
        <thead class="table-light"><tr><th scope="col">Orden</th><th scope="col">Fecha de ingreso</th><th scope="col">Estado</th><th scope="col">Opciones</th></tr></thead>
        <tbody>
            @forelse ($visits as $visit)
                <tr>
                    <th scope="row">{{ sprintf('OA-%06d', $visit->id) }}</th>
                    <td><span class="configuration-mobile-label" aria-hidden="true">Ingreso</span>{{ \Illuminate\Support\Carbon::parse($visit->created_at)->setTimezone('America/Lima')->format('d/m/Y H:i') }}</td>
                    <td><span class="badge {{ $visit->completed_at ? 'text-bg-success' : 'text-bg-info' }}">{{ $visit->completed_at ? 'Finalizada' : 'En curso' }}</span></td>
                    <td class="configuration-row-actions">
                        <div class="d-flex flex-wrap gap-2">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('clinical-history.index', $visit->id) }}">Ver historia</a>
                            @include('clinical-history.print-button', ['orderId' => $visit->id])
                            <a class="btn btn-sm btn-primary" href="{{ route('clinical-history.pdf', $visit->id) }}">
                                <i class="fa-solid fa-file-pdf me-1" aria-hidden="true"></i> Descargar PDF
                            </a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td class="configuration-empty" colspan="4">El paciente todavía no tiene atenciones clínicas registradas en esta sede.</td></tr>
            @endforelse
        </tbody>
    </table>
</section>
@include('clinical-history.preview-modal')
