@if ($prescription->reversed_at ?? null)
    <span class="badge text-bg-danger">Revertida</span>
@elseif ($prescription->dispensing_completed_at)
    <span class="badge text-bg-success">ENTREGADO</span>
    <small class="d-block text-body-secondary">Entrega completa</small>
@elseif ($prescription->dispensed_at)
    <span class="badge text-bg-info">PARCIAL</span>
@else
    <span class="badge text-bg-warning">PENDIENTE</span>
@endif
@if ($prescription->dispensed_at)
    <small class="d-block text-body-secondary">
        {{ $prescription->dispensing_completed_at ? 'Confirmado' : 'Última confirmación' }}:
        {{ \Illuminate\Support\Carbon::parse($prescription->dispensed_at)->setTimezone('America/Lima')->format('d/m/Y H:i') }}
    </small>
@endif
