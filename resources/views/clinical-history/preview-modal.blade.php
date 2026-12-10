<div class="modal fade" id="clinical-pdf-preview" tabindex="-1" aria-labelledby="clinical-pdf-title">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white flex-wrap gap-2">
                <h2 class="modal-title h5 me-auto" id="clinical-pdf-title">Vista previa</h2>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-sm btn-outline-light" data-pdf-open target="_blank" rel="noopener">
                        <i class="fa-solid fa-up-right-from-square me-1" aria-hidden="true"></i> Abrir aparte
                    </a>
                    <a class="btn btn-sm btn-info" data-pdf-save>
                        <i class="fa-solid fa-download me-1" aria-hidden="true"></i> Descargar
                    </a>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <nav class="nav nav-tabs px-3 pt-2 flex-nowrap overflow-x-auto" aria-label="Documentos disponibles" data-pdf-tabs-nav hidden></nav>
            <div class="modal-body p-0">
                <iframe class="d-block w-100 border-0" style="height: min(70vh, 760px)"
                    title="Vista previa del archivo" data-pdf-frame></iframe>
            </div>
        </div>
    </div>
</div>
