<div class="d-flex flex-wrap gap-2">
    @if ($showLink ?? false)
        <a class="btn btn-sm btn-outline-primary" href="{{ route('attention-orders.show', $order->id) }}">Ver orden</a>
    @endif
    @if (auth()->user()->hasPermission('attention-orders.edit'))
        <a class="btn btn-sm btn-outline-primary" href="{{ route('attention-orders.edit', $order->id) }}">
            <i class="fa-solid fa-pen me-1" aria-hidden="true"></i>Editar
        </a>
    @endif
    @if (auth()->user()->hasPermission('attention-orders.delete'))
        <form method="POST" action="{{ route('attention-orders.destroy', $order->id) }}"
            data-confirm-action="¿Eliminar la orden {{ sprintf('OA-%06d', $order->id) }}?">
            @csrf
            @method('DELETE')
            <button class="btn btn-sm btn-outline-danger" type="submit">
                <i class="fa-solid fa-trash me-1" aria-hidden="true"></i>Eliminar
            </button>
        </form>
    @endif
</div>
