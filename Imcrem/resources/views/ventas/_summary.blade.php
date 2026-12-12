@php
    $paymentTotal = max(1, (float) $summary['payments']->sum('total'));
    $paymentColors = ['#2563eb', '#60a5fa', '#f59e0b', '#8b5cf6'];
    $paymentStops = [];
    $paymentOffset = 0;
    foreach ($summary['payments'] as $index => $payment) {
        $share = (float) $payment->total / $paymentTotal * 100;
        $paymentStops[] = $paymentColors[$index % count($paymentColors)].' '.$paymentOffset.'% '.($paymentOffset + $share).'%';
        $paymentOffset += $share;
    }
    $change = $summary['change_percent'];
    $trendClass = $change === null ? 'is-neutral' : ($change > 0 ? 'is-up' : ($change < 0 ? 'is-down' : 'is-neutral'));
    $trendText = $change === null ? ($summary['total'] > 0 ? 'Hay ventas para comparar en el período.' : 'Sin ventas para comparar todavía.') : ($change > 0 ? 'Tus ventas subieron respecto al período anterior.' : ($change < 0 ? 'Tus ventas bajaron respecto al período anterior.' : 'Tus ventas se mantuvieron estables.'));
    $maxDaily = max(1, (float) ($summary['daily']->max('total') ?? 0));
@endphp

<details class="sales-summary" open>
    <summary class="sales-summary__header"><span><b>Resumen de ventas</b><small>{{ $summary['from']->format('d/m/Y') }} – {{ $summary['to']->format('d/m/Y') }}</small></span><i aria-hidden="true">⌄</i></summary>
    <div class="sales-summary__metrics">
        <div><span>Total vendido</span><strong>L {{ number_format($summary['total'], 2) }}</strong><small>Ventas confirmadas</small></div>
        <div><span>Cantidad de ventas</span><strong>{{ $summary['count'] }}</strong><small>Operaciones del período</small></div>
        <div><span>Ticket promedio</span><strong>L {{ number_format($summary['average'], 2) }}</strong><small>Por venta confirmada</small></div>
        <div><span>Venta más alta</span><strong>L {{ number_format($summary['highest'], 2) }}</strong><small>En este período</small></div>
    </div>
    <div class="sales-trend {{ $trendClass }}"><span class="sales-trend__icon">{{ $change > 0 ? '↗' : ($change < 0 ? '↘' : '→') }}</span><span>{{ $trendText }}</span>@if($change !== null)<b>{{ $change > 0 ? '+' : '' }}{{ number_format($change, 1) }}%</b>@endif</div>
    <div class="sales-summary__visuals">
        <div class="sales-visual-card"><div class="sales-visual-heading"><span><b>Ventas por fecha</b><small>Montos diarios del período</small></span><i class="sales-legend-dot"></i></div><div class="sales-bars">@forelse($summary['daily'] as $day)<div class="sales-bar" title="{{ date('d/m/Y', strtotime($day->dia)) }} · L {{ number_format($day->total, 2) }}"><span style="height:{{ max(5, ((float) $day->total / $maxDaily) * 100) }}%"></span><small>{{ date('d/m', strtotime($day->dia)) }}</small></div>@empty<p class="empty-state">No hay ventas en este período.</p>@endforelse</div></div>
        <div class="sales-visual-card"><div class="sales-visual-heading"><span><b>Métodos de pago</b><small>Cómo recibiste tus ventas</small></span></div>@if($summary['payments']->isEmpty())<p class="empty-state">Sin pagos registrados.</p>@else<div class="sales-payment-chart"><div class="sales-payment-donut" style="background:conic-gradient({{ implode(', ', $paymentStops) }})"><span>{{ $summary['count'] }}</span><small>ventas</small></div><div class="sales-payments">@foreach($summary['payments'] as $index => $payment)<div><span><i style="background:{{ $paymentColors[$index % count($paymentColors)] }}"></i>{{ ucfirst($payment->metodo_pago ?: 'Otro') }}</span><b>L {{ number_format($payment->total, 2) }}</b><small>{{ number_format((float) $payment->total / $paymentTotal * 100, 0) }}%</small></div>@endforeach</div></div>@endif</div>
    </div>
</details>
