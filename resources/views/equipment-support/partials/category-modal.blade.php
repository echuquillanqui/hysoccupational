<div class="modal fade" id="category-new" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="POST" action="{{ route('equipment-support.categories.store') }}">
        @csrf
        <div class="modal-header"><h2 class="modal-title h5">Nueva categoría de equipo</h2><button class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <div class="modal-body"><label class="form-label">Nombre *</label><input class="form-control" name="name" maxlength="100" required placeholder="Ej. Electrocardiógrafo"></div>
        <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Guardar categoría</button></div>
    </form></div>
</div>
