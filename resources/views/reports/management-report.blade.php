<!doctype html><html lang="es"><head><meta charset="utf-8"><style>
@page{margin:22px 28px}body{font-family:DejaVu Sans,sans-serif;color:#17233b;font-size:11px}.header{border-bottom:4px solid #27b2dc;padding-bottom:10px;margin-bottom:18px}.header h1{color:#1d315c;margin:0 0 5px;font-size:22px}.meta{color:#596579}.summary{background:#eef2ff;border:1px solid #cbd5ff;padding:10px;margin-bottom:16px}.chart{width:100%;height:300px;border:1px solid #d7deea;padding:12px;box-sizing:border-box}.bar-row{margin:8px 0;white-space:nowrap}.bar-label{display:inline-block;width:31%;overflow:hidden;text-overflow:ellipsis;vertical-align:middle}.bar-track{display:inline-block;width:55%;height:14px;background:#eef2f7;vertical-align:middle}.bar-fill{height:14px;background:#4f63f6}.bar-value{display:inline-block;width:11%;text-align:right}.plot{width:100%;height:275px}.donut-wrap{text-align:center;padding-top:25px}.legend{margin-top:12px}.legend span{display:inline-block;margin:3px 12px}.dot{width:9px;height:9px;display:inline-block;margin-right:4px}table{width:100%;border-collapse:collapse;margin-top:18px}th{background:#1d315c;color:white}th,td{padding:6px;border:1px solid #d7deea;text-align:left}td.num{text-align:right}.footer{margin-top:12px;color:#596579;font-size:9px}</style></head><body>
<div class="header"><h1>{{ $report->name }}</h1><div class="meta">SIG Gerencial · {{ $result['metric_label'] }} · generado {{ now('America/Lima')->format('d/m/Y H:i') }}</div></div>
<div class="summary"><strong>Total:</strong> {{ number_format($result['total'], 2) }} &nbsp; | &nbsp; <strong>Tipo de gráfico:</strong> {{ \App\Support\ManagementPivot::CHARTS[$report->definition['chart_type']] ?? 'Barras' }}</div>
@php
    $max = max(1, (float) $result['rows']->max('value'));
@endphp
@if($report->definition['chart_type'] === 'line')
@php
    $points = $result['rows']->values()->map(function ($row, $index) use ($result, $max) {
        $count = max(1, $result['rows']->count() - 1);
        return (40 + $index * (880 / $count)).','.(245 - ((float) $row['value'] / $max) * 205);
    })->implode(' ');
@endphp
<div class="chart"><svg class="plot" viewBox="0 0 960 270"><line x1="40" y1="245" x2="930" y2="245" stroke="#9aa6b7"/><line x1="40" y1="35" x2="40" y2="245" stroke="#9aa6b7"/><polyline points="{{ $points }}" fill="none" stroke="#4f63f6" stroke-width="5"/>@foreach($result['rows']->values() as $i=>$row)@php
    $x = 40 + $i * (880 / max(1, $result['rows']->count() - 1));
    $y = 245 - ((float) $row['value'] / $max) * 205;
@endphp
<circle cx="{{ $x }}" cy="{{ $y }}" r="5" fill="#4f63f6"/><text x="{{ $x }}" y="{{ $y-10 }}" text-anchor="middle" font-size="12">{{ $row['value'] }}</text>@endforeach</svg></div>
@elseif($report->definition['chart_type'] === 'doughnut')
@php
    $colors = ['#4f63f6','#16a36a','#f0a020','#e45454','#27b2dc','#845ec2','#d65db1','#ff9671','#008f7a','#2c73d2'];
    $offset = 25;
@endphp
<div class="chart donut-wrap"><svg width="230" height="230" viewBox="0 0 42 42">@foreach($result['rows'] as $i=>$row)@php
    $pct = $result['total'] ? ((float) $row['value'] * 100 / $result['total']) : 0;
@endphp
<circle cx="21" cy="21" r="15.9155" fill="transparent" stroke="{{ $colors[$i%count($colors)] }}" stroke-width="8" stroke-dasharray="{{ $pct }} {{ 100-$pct }}" stroke-dashoffset="{{ $offset }}"/>@php
    $offset -= $pct;
@endphp
@endforeach<circle cx="21" cy="21" r="10" fill="white"/></svg><div class="legend">@foreach($result['rows'] as $i=>$row)<span><i class="dot" style="background:{{ $colors[$i%count($colors)] }}"></i>{{ $row['label'] }} ({{ $row['value'] }})</span>@endforeach</div></div>
@else
<div class="chart">@foreach($result['rows'] as $row)<div class="bar-row"><span class="bar-label">{{ $row['label'] }}</span><span class="bar-track"><span class="bar-fill" style="display:block;width:{{ ((float)$row['value']/$max)*100 }}%"></span></span><span class="bar-value">{{ $row['value'] }}</span></div>@endforeach</div>
@endif
<table><thead><tr><th>Grupo</th><th style="text-align:right">Valor</th><th style="text-align:right">Participación</th></tr></thead><tbody>@forelse($result['rows'] as $row)<tr><td>{{ $row['label'] }}</td><td class="num">{{ number_format($row['value'],2) }}</td><td class="num">{{ $result['total'] ? number_format($row['value']*100/$result['total'],1).'%' : '0%' }}</td></tr>@empty<tr><td colspan="3">No existen datos para los filtros guardados.</td></tr>@endforelse</tbody></table>
<div class="footer">Reporte generado desde el constructor del SIG Gerencial.</div></body></html>
