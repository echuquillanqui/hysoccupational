<p class="mb-1">{{ $order->first_names }} {{ $order->last_names }}</p>
<div class="d-flex flex-wrap gap-2" aria-label="Datos de la atención">
    <span class="badge text-bg-light border">N.° DE HCL: {{ $order->document_number }}</span>
    <span class="badge text-bg-info">TIPO DE ATENCIÓN: {{ \App\Http\Controllers\AttentionOrderController::CARE_TYPES[$order->care_type] ?? strtoupper($order->care_type ?: 'No especificado') }}</span>
</div>
