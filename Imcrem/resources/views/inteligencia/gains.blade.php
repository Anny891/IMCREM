<x-app-layout title="Ganancias" :breadcrumbs="[['label' => 'Inteligencia empresarial'], 'Ganancias']">
<link rel="stylesheet" href="{{ asset('css/inteligencia.css') }}">
<link rel="stylesheet" href="{{ asset('css/inteligencia-charts.css') }}">
<link rel="stylesheet" href="{{ asset('css/gains-friendly.css') }}">

@php
    $income = (float) $data['income'];
    $cost = (float) $data['cost'];
    $gross = (float) $data['gross'];
    $payroll = (float) $data['payroll'];
    $expenses = (float) $data['expenses'];
    $operating = (float) $data['operating'];
    $margin = $income > 0 ? ($operating / $income) * 100 : null;
    $status = $operating < 0
        ? ['class' => 'is-loss', 'label' => 'Operando con pérdida', 'text' => 'Los costos y gastos fueron mayores que lo vendido.']
        : ($income > 0 && $margin < 5
            ? ['class' => 'is-tight', 'label' => 'Margen ajustado', 'text' => 'El resultado es positivo, pero conviene revisar los gastos.']
            : ['class' => 'is-good', 'label' => 'Buen desempeño', 'text' => 'Después de los costos y gastos, el período terminó en positivo.']);
    $summary = $income === 0.0
        ? 'Todavía no hay ventas confirmadas en este período para interpretar el resultado.'
        : ($operating < 0
            ? 'Vendiste L '.number_format($income, 2).' y, después de costos, nóminas y gastos, el negocio cerró con una pérdida de L '.number_format(abs($operating), 2).'.'
            : ($income > 0 && $margin < 5
                ? 'Vendiste L '.number_format($income, 2).' y te quedaron L '.number_format($operating, 2).'. El resultado es positivo, aunque el margen es ajustado.'
                : 'Vendiste L '.number_format($income, 2).' y, después de costos, nóminas y gastos, te quedaron L '.number_format($operating, 2).'.'));
    $maxDaily = max(1, (float) collect($data['daily'])->max('income'));
    $periodo = request('periodo', 'mes');
@endphp

<div class="page-heading gains-heading">
    <div><span class="eyebrow">GESTIÓN FINANCIERA</span><h2>¿Cómo le fue a tu negocio?</h2><p>Una lectura sencilla del resultado de tus operaciones confirmadas.</p></div>
    <form class="period-filter" method="GET">
        <label class="sr-only" for="gains-period">Período</label>
        <select id="gains-period" name="periodo">
            @foreach(['hoy' => 'Hoy', 'semana' => 'Semana actual', 'quincena' => 'Quincena actual', 'mes' => 'Mes actual', 'anterior' => 'Mes anterior', 'año' => 'Año actual'] as $value => $label)
                <option value="{{ $value }}" @selected($periodo === $value)>{{ $label }}</option>
            @endforeach
        </select><button class="button button--primary">Consultar</button>
    </form>
</div>
<div class="period-caption">{{ $data['period']['label'] }} · Honduras</div>

<section class="gains-result {{ $status['class'] }}" aria-label="Resultado del período">
    <div><span class="eyebrow">RESULTADO DEL PERÍODO</span><h3>Ganancia final del período</h3><p>{{ $status['text'] }}</p></div>
    <div class="gains-result__value"><strong>L {{ number_format($operating, 2) }}</strong><span>{{ $status['label'] }}</span></div>
</section>

<section class="bi-metrics gains-metrics" aria-label="Resumen de ganancias">
    <div><small>Vendiste en el período</small><strong>L {{ number_format($income, 2) }}</strong><span>Ventas confirmadas del rango elegido.</span></div>
    <div><small>Te costó vender</small><strong>L {{ number_format($cost, 2) }}</strong><span>Costo histórico de los productos vendidos.</span></div>
    <div><small>Ganancia antes de gastos</small><strong>L {{ number_format($gross, 2) }}</strong><span>Lo vendido menos el costo de productos.</span></div>
    <div class="bi-metric--highlight {{ $operating < 0 ? 'is-negative' : '' }}"><small>Ganancia final</small><strong>L {{ number_format($operating, 2) }}</strong><span>Después de nóminas y gastos confirmados.</span></div>
</section>

<section class="bi-chart-grid gains-content">
    <article class="dashboard-panel bi-chart-panel gains-chart">
        <div class="panel-heading"><div><span class="eyebrow">VENTAS CONFIRMADAS</span><h3>¿Cuánto vendiste cada día?</h3><p class="panel-subtitle">Así se repartieron tus ventas durante el período.</p></div><span class="bi-legend"><i class="bi-dot bi-dot--income"></i>Ventas</span></div>
        <div class="bi-bars">@forelse($data['daily'] as $day)<div class="bi-bar" title="{{ $day['label'] }} · L {{ number_format($day['income'], 2) }}"><div class="bi-bar__track"><i style="height:{{ max(4, $day['income'] / $maxDaily * 100) }}%"></i></div><b>L {{ number_format($day['income'], 0) }}</b><small>{{ $day['label'] }}</small></div>@empty<p class="empty-state">No hay ventas confirmadas en este período.</p>@endforelse</div>
    </article>
    <article class="dashboard-panel bi-breakdown gains-breakdown">
        <div class="panel-heading"><div><span class="eyebrow">PASO A PASO</span><h3>Cómo se obtiene tu resultado</h3><p class="panel-subtitle">El cálculo se construye con datos reales.</p></div></div>
        <p><i>1</i><span>Lo que vendiste</span><strong>L {{ number_format($income, 2) }}</strong></p>
        <p><i>2</i><span>Lo que te costó vender</span><strong>− L {{ number_format($cost, 2) }}</strong></p>
        <p class="bi-subtotal"><i>3</i><span>Ganancia antes de gastos</span><strong>L {{ number_format($gross, 2) }}</strong></p>
        <p><i>4</i><span>Nóminas y gastos del negocio</span><strong>− L {{ number_format($payroll + $expenses, 2) }}</strong></p>
        <p class="bi-total"><i>5</i><span>Ganancia final del período</span><strong>L {{ number_format($operating, 2) }}</strong></p>
    </article>
</section>

<section class="dashboard-panel gains-summary"><span class="eyebrow">RESUMEN</span><p>{{ $summary }}</p><a class="button button--ghost" href="{{ route('inteligencia.analysis') }}">Ver análisis</a></section>
</x-app-layout>
