<!doctype html><html lang="es"><head><meta charset="utf-8"><title>{{ $number }}</title><style>
@page{margin:10mm}body{font-family:DejaVu Sans,sans-serif;color:#050505;border:6px solid #050505;padding:10mm;box-sizing:border-box}.top{border-bottom:4px solid #050505;padding-bottom:8px}.eyebrow{font-size:17px;font-weight:bold;letter-spacing:3px;text-transform:uppercase}.code{float:right;text-align:right;font-size:16px;font-weight:bold}.section-title{font-size:14px;font-weight:bold;letter-spacing:2px;margin-top:12px}.destination{font-size:34px;font-weight:bold;line-height:1.15;margin:5px 0}.site{font-size:30px;font-weight:bold;border-top:4px solid #111;border-bottom:4px solid #111;padding:9px 0;margin:8px 0}.address{font-size:21px;font-weight:bold;min-height:25px}.recipient{font-size:19px;margin-top:8px}.sender-box{border:3px solid #111;padding:8px 12px;margin-top:12px;font-size:17px}.sender-name{font-size:22px;font-weight:bold}.footer{margin-top:12px;font-size:16px}.warning{text-align:center;font-size:16px;font-weight:bold;letter-spacing:2px;margin-top:10px}
</style></head><body>
<div class="top"><div class="code">{{ $number }}<br>{{ sprintf('SOL-%06d',$header->id) }}</div><div class="eyebrow">Rótulo de envío</div></div>
<div class="section-title">DESTINATARIO / EMPRESA RECEPTORA</div><div class="destination">{{ mb_strtoupper($site->company->legal_name) }}</div><div class="site">DESTINO: {{ mb_strtoupper($site->name) }}</div>
<div class="address">
@if($site->address)
    {{ $site->address }}
@elseif($site->company->address)
    {{ $site->company->address }}
@else
    Dirección no registrada
@endif
</div>
<div class="recipient"><strong>RECIBE / SOLICITANTE:</strong> {{ mb_strtoupper($header->requester) }} @if($site->phone) · <strong>TEL.:</strong> {{ $site->phone }}@endif</div>
<div class="sender-box"><div class="section-title" style="margin-top:0">REMITENTE</div><span class="sender-name">ALMACÉN DE DESPACHO</span><br><strong>Enviado por:</strong> {{ mb_strtoupper($header->dispatcher) }}</div>
<div class="footer"><strong>BULTOS:</strong> ____________ &nbsp;&nbsp;&nbsp; <strong>REFERENCIA:</strong> Solicitud {{ sprintf('SOL-%06d',$header->id) }}</div><div class="warning">ENTREGAR ÚNICAMENTE EN EL DESTINO INDICADO</div>
</body></html>
