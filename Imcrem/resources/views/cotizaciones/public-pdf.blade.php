<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        body{font:12px Arial,sans-serif;color:#172554;margin:34px}h1{margin:0;color:#172554;font-size:22px}h2{margin:24px 0 8px;color:#2563eb;font-size:15px}.brand{padding-bottom:16px;border-bottom:2px solid #2563eb}.brand small,.muted{color:#64748b}.meta{width:100%;margin:22px 0;border-collapse:separate;border-spacing:6px}.meta td{padding:10px;border:1px solid #dbe4f0;background:#f8fbff}.meta small,.meta strong{display:block}.meta small{margin-bottom:5px;color:#64748b}.items{width:100%;border-collapse:collapse;margin-top:18px}.items th{padding:9px;background:#eff6ff;color:#51698d;font-size:10px;text-align:left;text-transform:uppercase}.items td{padding:10px 9px;border-bottom:1px solid #e2e8f0}.right{text-align:right}.total{margin-top:20px;padding-top:12px;border-top:2px solid #dbeafe;text-align:right;font-size:18px;font-weight:bold}.note{margin-top:24px;color:#64748b;line-height:1.5}
    </style>
</head>
<body>
    <div class="brand"><small>IMCREM · Cotización comercial</small><h1>{{ $q->empresa->nombre }}</h1><span class="muted">{{ $q->numero_cotizacion }}</span></div>
    <table class="meta"><tr><td><small>Cliente</small><strong>{{ $q->nombre_cliente }}</strong></td><td><small>Válida hasta</small><strong>{{ $q->fecha_vencimiento?->format('d/m/Y') }}</strong></td><td><small>Estado</small><strong>{{ ucfirst($q->estado) }}</strong></td></tr></table>
    <table class="items"><thead><tr><th>Producto</th><th>Presentación</th><th>Cantidad</th><th class="right">Precio</th><th class="right">Subtotal</th></tr></thead><tbody>@foreach($q->detalles as $d)<tr><td>{{ $d->nombre_producto }}</td><td>{{ $d->nombre_presentacion }}</td><td>{{ \App\Support\InventarioCantidad::formato($d->cantidad) }}</td><td class="right">L {{ number_format($d->precio_unitario,2) }}</td><td class="right">L {{ number_format($d->subtotal,2) }}</td></tr>@endforeach</tbody></table>
    <div class="total">Total: L {{ number_format($q->total,2) }}</div>
    <p class="note">Esta propuesta está sujeta a su vigencia y a la disponibilidad de existencias. No constituye factura ni comprobante de pago.</p>
</body>
</html>
