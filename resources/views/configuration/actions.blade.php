<div class="d-flex flex-wrap gap-2">
    @if (isset($sitesUrl))
        <a class="btn btn-sm btn-primary" href="{{ $sitesUrl }}">
            <i class="fa-solid fa-location-dot me-1" aria-hidden="true"></i>Sedes
        </a>
    @endif
    @if ($actor->hasPermission('configuration.edit'))
        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#{{ $id }}" aria-label="Editar {{ $label }}">Editar</button>
    @endif
    @if ($actor->hasPermission('configuration.delete'))
        <form method="POST" action="{{ $url }}" data-confirm-action="¿Eliminar esta {{ $label }}?">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Eliminar {{ $label }}">Eliminar</button>
        </form>
    @endif
</div>
