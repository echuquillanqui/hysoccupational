<!doctype html><html lang="es"><head><meta charset="utf-8"><title>{{ $number }}</title><style>
@page{margin:12mm}body{font-family:DejaVu Sans,sans-serif;color:#111827;border:4px solid #111827;padding:14mm;box-sizing:border-box}.eyebrow{font-size:12px;font-weight:bold;letter-spacing:2px;text-transform:uppercase}.destination{font-size:27px;font-weight:bold;line-height:1.2;margin:12px 0}.site{font-size:23px;border-top:2px solid #111827;border-bottom:2px solid #111827;padding:10px 0;margin:10px 0}.address{font-size:15px;min-height:20px}.footer{margin-top:18px;font-size:13px}.code{float:right;text-align:right;font-size:12px}
</style></head><body>
<div class="code">{{ $number }}<br>Solicitud {{ sprintf('SOL-%06d',$header->id) }}</div><div class="eyebrow">Rótulo de envío · Destino</div>
<div class="destination">{{ $site->company->legal_name }}</div><div class="site">SEDE: {{ mb_strtoupper($site->name) }}</div>
<div class="address">
@if($site->address)
    {{ $site->address }}
@elseif($site->company->address)
    {{ $site->company->address }}
@else
    Dirección no registrada
@endif
</div>
<div class="footer"><strong>Solicitante:</strong> {{ $header->requester }}<br><strong>Bultos / observación:</strong> ________________________________________________</div>
</body></html>
