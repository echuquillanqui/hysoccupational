<div class="d-flex flex-wrap gap-2">
    @if ($showLink ?? false)
        <a class="btn btn-sm btn-outline-primary" href="{{ route('clinical-history.show', [$order->id, $entry]) }}">Ver evolución</a>
    @endif
    @if (!$order->completed_at && auth()->user()->hasPermission('clinical-history.edit'))
        <a class="btn btn-sm btn-outline-primary" href="{{ route('clinical-history.edit', [$order->id, $entry]) }}"><i class="fa-solid fa-pen me-1" aria-hidden="true"></i>Editar</a>
    @endif
    @if (!$entry->is_draft && !$order->completed_at && auth()->user()->hasPermission('clinical-history.delete'))
        <form method="POST" action="{{ route('clinical-history.destroy', [$order->id, $entry]) }}"
            data-confirm-action="¿Anular esta evolución clínica?" data-confirm-label="Anular">
            @csrf
            @method('DELETE')
            <button class="btn btn-sm btn-outline-danger" type="submit">Anular</button>
        </form>
    @endif
</div>
