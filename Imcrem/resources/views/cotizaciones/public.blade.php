<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="robots" content="noindex,nofollow">
    <meta name="referrer" content="no-referrer">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $q->numero_cotizacion }} · {{ $q->empresa->nombre }}</title>
    <link rel="stylesheet" href="{{ asset('css/imcrem.css') }}">
    <link rel="stylesheet" href="{{ asset('css/cotizaciones.css') }}">
    <link rel="stylesheet" href="{{ asset('css/cotizacion-public-premium.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/cotizacion-public-actions.css') }}?v=1">
</head>
<body class="quote-public">
<main>
    <header>
        <div class="brand-mark">IMCREM</div>
        <div><h1>{{ $q->empresa->nombre }}</h1><p>Cotización comercial · {{ $q->numero_cotizacion }}</p></div>
    </header>
    @if(session('status'))<div class="alert alert--success">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="alert alert--error">{{ $errors->first() }}</div>@endif
    <section class="public-card">
        <div class="quote-info">
            <div><small>Cliente</small><strong>{{ $q->nombre_cliente }}</strong></div>
            <div><small>Válida hasta</small><strong>{{ $q->fecha_vencimiento?->format('d/m/Y') }}</strong></div>
            <div><small>Estado</small><strong>{{ ucfirst($q->estado) }}</strong></div>
        </div>
        <div class="table-wrap"><table class="data-table">
            <thead><tr><th>Producto</th><th>Presentación</th><th>Cantidad</th><th>Precio</th><th>Subtotal</th></tr></thead>
            <tbody>
            @foreach($q->detalles as $d)
                <tr><td>{{ $d->nombre_producto }}</td><td>{{ $d->nombre_presentacion }}</td><td>{{ \App\Support\InventarioCantidad::formato($d->cantidad) }}</td><td>L {{ number_format($d->precio_unitario, 2) }}</td><td>L {{ number_format($d->subtotal, 2) }}</td></tr>
            @endforeach
            </tbody>
        </table></div>
        <div class="quote-total"><span>Total</span><strong>L {{ number_format($q->total, 2) }}</strong></div>
        <p>Esta propuesta está sujeta a su vigencia y a la disponibilidad de existencias. No constituye factura ni comprobante de pago.</p>
        @if($q->estado === 'pendiente')
            <div class="quote-actions">
                <form method="POST" action="{{ route('cotizaciones.public.respond', $q->token_publico, false) }}">@csrf<input type="hidden" name="respuesta" value="aceptada"><button class="button button--primary" onclick="return confirm('¿Deseas aceptar esta cotización?')">Aceptar cotización</button></form>
                <form method="POST" action="{{ route('cotizaciones.public.respond', $q->token_publico, false) }}">@csrf<input type="hidden" name="respuesta" value="rechazada"><button class="button button--ghost" onclick="return confirm('¿Deseas rechazar esta cotización?')">Rechazar</button></form>
            </div>
        @endif
        @if($q->public_whatsapp)<a class="button button--ghost" href="https://wa.me/504{{ preg_replace('/\D+/', '', $q->public_whatsapp) }}?text={{ rawurlencode('Hola, deseo consultar la cotización '.$q->numero_cotizacion) }}" target="_blank">Contactar por WhatsApp</a>@endif
        <button class="button button--ghost" onclick="print()">Imprimir</button>
        <a class="button button--pdf" href="{{ route('cotizaciones.public.pdf', $q->token_publico) }}">Descargar PDF</a>
    </section>
</main>
</body>
</html>
