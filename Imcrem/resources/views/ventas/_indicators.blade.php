@php
    $products = collect($today['products'] ?? []);
    $productsMax = max(1, (float) $products->max('cantidad'));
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
    <article class="pos-chart-card">
        <div class="pos-chart-heading"><div><span class="eyebrow">Rendimiento del día</span><h3>Productos más vendidos</h3></div><span class="pos-chart-badge">Top {{ min(3, $products->count()) }}</span></div>
        @if($products->isEmpty())
            <div class="pos-chart-empty"><span>—</span><p>Sin ventas confirmadas hoy</p></div>
        @else
            <div class="pos-products-ranking">
                @foreach($products as $index => $product)
                    @php($quantity = rtrim(rtrim(number_format((float) $product['cantidad'], 3, '.', ''), '0'), '.'))
                    <div class="pos-product-rank">
                        <div class="pos-product-rank__head"><span class="pos-product-rank__number">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span><strong title="{{ $product['nombre'] }}">{{ $product['nombre'] }}</strong><b>{{ $quantity }} {{ $product['unidad'] }}</b></div>
                        <div class="pos-product-rank__track"><i style="width:{{ max(8, (float) $product['cantidad'] / $productsMax * 100) }}%"></i></div>
                    </div>
                @endforeach
            </div>
        @endif
    </article>
    <article class="pos-chart-card"><div class="pos-chart-heading"><div><span class="eyebrow">Cobros del día</span><h3>Métodos de pago</h3></div><span class="pos-chart-badge">{{ $payments->count() }}</span></div>@if($payments->isEmpty())<div class="pos-chart-empty"><span>◌</span><p>Sin ventas suficientes para mostrar la gráfica</p></div>@else<div class="pos-payment-summary"><div class="pos-payment-donut" style="background:conic-gradient({{ implode(', ', $paymentStops) }})"><span>{{ $today['count'] }}</span><small>ventas</small></div><div class="pos-payment-legend">@foreach($payments as $index => $payment)<div><i style="background:{{ $paymentColors[$index % count($paymentColors)] }}"></i><span>{{ ucfirst($payment->metodo_pago ?: 'Otro') }}</span><strong>L {{ number_format($payment->total, 2) }}</strong></div>@endforeach</div></div>@endif</article>
</section>
