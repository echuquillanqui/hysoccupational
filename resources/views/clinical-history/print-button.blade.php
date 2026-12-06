<button type="button" class="btn btn-sm btn-outline-primary text-nowrap"
    data-bs-toggle="modal" data-bs-target="#clinical-pdf-preview"
    data-pdf-preview="{{ route('clinical-history.pdf', ['order' => $orderId, 'preview' => 1]) }}"
    data-pdf-download="{{ route('clinical-history.pdf', $orderId) }}"
    data-pdf-title="Historia clínica · {{ sprintf('OA-%06d', $orderId) }}">
    <i class="fa-solid fa-eye me-1" aria-hidden="true"></i> Vista previa
</button>
