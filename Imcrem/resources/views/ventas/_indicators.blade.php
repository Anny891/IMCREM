@php
    $hourly = collect($today['hourly'] ?? []);
    $hourlyMax = max(1, (float) $hourly->max('total'));
    $payments = collect($today['payments'] ?? []);
    $paymentTotal = max(1, (float) $payments->sum('total'));
    $paymentColors = ['#2563EB', '#60A5FA', '#F59E0B', '#8B5CF6'];
    $paymentStops = [];
    $paymentOffset = 0;
    foreach ($payments as $index => $payment) {
        $percent = (float) $payment->total / $paymentTotal * 100;
        $paymentStops[] = $paymentColors[$index % count($paymentColors)].' '.$paymentOffset.'% '.($paymentOffset + $percent).'%';
        $paymentOffset += $percent;
    }
@endphp
<section class="sales-indicators" aria-label="Indicadores de ventas del día">
    <div><span>Vendido hoy</span><strong>L {{ number_format($today['total'], 2) }}</strong></div>
    <div><span>Ventas realizadas</span><strong>{{ $today['count'] }}</strong></div>
    <div><span>Promedio por venta</span><strong>L {{ number_format($today['average'], 2) }}</strong></div>
</section>
<section class="pos-insights" aria-label="Resumen visual de ventas del día">
    <article class="pos-chart-card"><div class="pos-chart-heading"><div><span class="eyebrow">Actividad del día</span><h3>Ventas por horario</h3></div><span class="pos-chart-badge">Hoy</span></div>@if($hourly->isEmpty())<div class="pos-chart-empty"><span>⌁</span><p>Sin ventas suficientes para mostrar la gráfica</p></div>@else<div class="pos-hourly-chart">@foreach($hourly as $point)<div class="pos-hour-bar" title="{{ $point->hora }} · L {{ number_format($point->total, 2) }}"><div><i style="height:{{ max(8, $point->total / $hourlyMax * 100) }}%"></i></div><small>{{ $point->hora }}</small></div>@endforeach</div><small class="pos-chart-note">{{ $today['count'] }} ventas confirmadas · L {{ number_format($today['total'], 2) }}</small>@endif</article>
    <article class="pos-chart-card"><div class="pos-chart-heading"><div><span class="eyebrow">Cobros del día</span><h3>Métodos de pago</h3></div><span class="pos-chart-badge">{{ $payments->count() }}</span></div>@if($payments->isEmpty())<div class="pos-chart-empty"><span>◌</span><p>Sin ventas suficientes para mostrar la gráfica</p></div>@else<div class="pos-payment-summary"><div class="pos-payment-donut" style="background:conic-gradient({{ implode(', ', $paymentStops) }})"><span>{{ $today['count'] }}</span><small>ventas</small></div><div class="pos-payment-legend">@foreach($payments as $index => $payment)<div><i style="background:{{ $paymentColors[$index % count($paymentColors)] }}"></i><span>{{ ucfirst($payment->metodo_pago ?: 'Otro') }}</span><strong>L {{ number_format($payment->total, 2) }}</strong></div>@endforeach</div></div>@endif</article>
</section>
