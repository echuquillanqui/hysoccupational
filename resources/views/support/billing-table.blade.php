<div class="configuration-directory"><table class="table align-middle mb-0"><thead><tr><th>Cargo</th><th>Empresa</th><th>Importe</th><th>Pagado</th><th>Saldo</th><th>Vence</th><th>Estado / registrar pago</th></tr></thead><tbody>
@forelse($invoices as $invoice)
    @php($balance=(float)$invoice->amount-(float)$invoice->paid_amount)
    <tr><th>{{ $invoice->number }}</th><td>{{ $invoice->company->legal_name }}<small class="d-block text-body-secondary">{{ $invoice->subscription->plan->name }}</small></td><td>{{ $invoice->currency }} {{ number_format($invoice->amount,2) }}</td><td>{{ number_format($invoice->paid_amount,2) }}</td><td>{{ number_format($balance,2) }}</td><td>{{ $invoice->due_on->format('d/m/Y') }}</td><td>
        @if((float)$invoice->amount===0.0)<span class="badge text-bg-secondary">Sin costo</span>@else<span class="badge text-bg-{{ $invoice->status==='paid'?'success':($invoice->status==='partial'?'info':($invoice->status==='overdue'?'danger':'warning')) }}">{{ ['paid'=>'Pagado','partial'=>'Pago parcial','pending'=>'Pendiente','overdue'=>'Vencido'][$invoice->status]??$invoice->status }}</span>@endif
        @if($invoice->payments->isNotEmpty())
            <details class="small mt-2"><summary>Historial de pagos ({{ $invoice->payments->count() }})</summary><div class="d-grid gap-2 mt-2">@foreach($invoice->payments as $payment)<div class="border rounded p-2"><strong>{{ $payment->paid_on->format('d/m/Y') }} · {{ $invoice->currency }} {{ number_format($payment->amount,2) }}</strong><div>{{ ucfirst($payment->method) }}{{ $payment->reference?' · Operación '.$payment->reference:'' }}</div><div class="text-body-secondary">Registrado por {{ $payment->recorder?->name }} · {{ $payment->created_at->setTimezone('America/Lima')->format('d/m/Y H:i') }}</div>@if($payment->notes)<div>{{ $payment->notes }}</div>@endif @if($payment->proof_path)<a href="{{ route('support.payments.proof',$payment) }}"><i class="fa-solid fa-paperclip me-1"></i>Descargar comprobante</a>@endif</div>@endforeach</div></details>
        @endif
        @if($balance>0)
            <form class="row g-2 mt-2" method="POST" action="{{ route('support.payments.store',$invoice) }}" enctype="multipart/form-data">@csrf
                <div class="col-sm-6 col-xl-3"><label class="form-label small">Fecha *</label><input class="form-control form-control-sm" name="paid_on" type="date" value="{{ today('America/Lima')->toDateString() }}" required></div>
                <div class="col-sm-6 col-xl-3"><label class="form-label small">Monto *</label><input class="form-control form-control-sm" name="amount" type="number" min="0.01" max="{{ $balance }}" step="0.01" placeholder="0.00" required></div>
                <div class="col-sm-6 col-xl-3"><label class="form-label small">Método *</label><select class="form-select form-select-sm" name="method" required><option value="transfer">Transferencia</option><option value="yape">Yape</option><option value="plin">Plin</option><option value="cash">Efectivo</option><option value="deposit">Depósito</option><option value="other">Otro</option></select></div>
                <div class="col-sm-6 col-xl-3"><label class="form-label small">N.º de operación</label><input class="form-control form-control-sm" name="reference" maxlength="100"></div>
                <div class="col-md-6"><label class="form-label small">Observaciones</label><input class="form-control form-control-sm" name="notes" maxlength="1000"></div>
                <div class="col-md-6"><label class="form-label small">Comprobante (PDF/JPG/PNG, máx. 5 MB)</label><input class="form-control form-control-sm" name="proof" type="file" accept=".pdf,.jpg,.jpeg,.png"></div>
                <div class="col-12"><button class="btn btn-sm btn-success"><i class="fa-solid fa-money-check-dollar me-1"></i>Registrar pago</button></div>
            </form>
        @endif
    </td></tr>
@empty
    <tr><td colspan="7" class="configuration-empty">No hay cargos para este mes.</td></tr>
@endforelse
</tbody></table></div>
