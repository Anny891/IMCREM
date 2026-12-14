<?php

namespace App\Services;

use App\Models\{Bitacora, Cliente, Cotizacion, DetalleVenta, Empresa, MovimientoInventario, PresentacionProducto, Producto, User, Venta};
use App\Support\InventarioCantidad;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;

class VentaService
{
    public function registrar(array $d, User $a, bool $canDiscount, bool $canSeeCosts, ?array $agreed = null, ?int $quoteId = null): Venta
    {
        if (!$canDiscount && $this->hasDiscount($d)) throw new LogicException('No tienes autorización para aplicar descuentos.');
        $key = trim((string) ($d['idempotency_key'] ?? ''));
        $fingerprint = $key === '' ? null : $this->fingerprint($d, $agreed, $quoteId);
        try {
            return DB::transaction(function () use ($d, $a, $canSeeCosts, $agreed, $quoteId, $key, $fingerprint): Venta {
                if ($key !== '') { $existing = $this->existing($a, $key); if ($existing) return $this->sameOperation($existing, $fingerprint); }
                $e = Empresa::findOrFail($a->empresa_id);
                $this->payment($d);
                $c = $this->client($d, $a);
                $rows = collect($d['detalles']);
                $ids = $rows->pluck('producto_id')->map(fn ($v) => (int) $v)->unique()->sort()->values();
                $ps = Producto::where('empresa_id', $a->empresa_id)->whereIn('id', $ids)->where('estado', true)->lockForUpdate()->get()->keyBy('id');
                if ($ps->count() !== $ids->count()) throw new LogicException('Uno o más productos no están disponibles.');
                if ($key !== '') { $existing = $this->existing($a, $key); if ($existing) return $this->sameOperation($existing, $fingerprint); }
                $items = [];
                $subtotal = 0;
                foreach ($rows as $index => $r) {
                    $p = $ps[(int) $r['producto_id']];
                    $pr = $this->presentation($p, $r['presentacion_id'] ?? null);
                    $eq = (float) ($pr?->unidades_equivalentes ?? 1);
                    if (!InventarioCantidad::valida($r['cantidad'], $pr ? 'Unidad' : $p->unidad_medida, true)) throw new LogicException('Cantidad inválida.');
                    $base = round((float) $r['cantidad'] * $eq, 3);
                    if ($base > (float) $p->stock_actual) throw new LogicException('Existencias insuficientes para ' . $p->nombre . '.');
                    $fixed = $agreed[$index] ?? null;
                    $currentPrice = (float) ($pr?->precio_venta ?? $p->precio_venta);
                    if ($fixed === null && abs((float) ($r['precio_confirmado'] ?? $currentPrice) - $currentPrice) > .005) throw new LogicException('El precio de un producto cambió. Revisa la venta y confirma nuevamente.');
                    $price = (float) ($fixed['price'] ?? $currentPrice);
                    $gross = round((float) $r['cantidad'] * $price, 2);
                    $disc = $fixed ? min((float) $fixed['discount'], $gross) : $this->discount($r['descuento_tipo'] ?? null, $r['descuento_valor'] ?? 0, $gross);
                    $items[] = ['p' => $p, 'pr' => $pr, 'eq' => $eq, 'qty' => (float) $r['cantidad'], 'base' => $base, 'price' => $price, 'gross' => $gross, 'disc' => $disc, 'net' => round($gross - $disc, 2), 'cost' => (float) $p->costo_promedio];
                    $subtotal += $gross;
                }
                $required = [];
                foreach ($items as $item) $required[$item['p']->id] = round(($required[$item['p']->id] ?? 0) + $item['base'], 3);
                foreach ($required as $productId => $base) if ($base > (float) $ps[$productId]->stock_actual) throw new LogicException('Existencias insuficientes para ' . $ps[$productId]->nombre . '.');
                $lineNet = array_sum(array_column($items, 'net'));
                $general = $this->discount($d['descuento_tipo'] ?? null, $d['descuento_valor'] ?? 0, $lineNet);
                $totalDisc = round($subtotal - $lineNet + $general, 2);
                $total = round($subtotal - $totalDisc, 2);
                if ($d['metodo_pago'] === 'efectivo' && (float) ($d['efectivo_recibido'] ?? 0) < $total) throw new LogicException('El efectivo recibido es inferior al total.');
                $this->warning($items, $general, $lineNet, $d, $a, $canSeeCosts);
                $s = new Venta;
                $s->forceFill(['empresa_id' => $a->empresa_id, 'cliente_id' => $c?->id, 'user_id' => $a->id, 'cotizacion_id' => $quoteId, 'idempotency_key' => $key ?: null, 'idempotency_fingerprint' => $fingerprint, 'numero_venta' => $this->number($a->empresa_id), 'fecha' => now(), 'nombre_cliente' => $d['nombre_cliente'] ?? $c?->nombre, 'rtn_cliente' => $d['rtn_cliente'] ?? $c?->rtn, 'telefono_cliente' => $d['telefono_cliente'] ?? $c?->telefono, 'subtotal' => $subtotal, 'descuento' => $totalDisc, 'total' => $total, 'metodo_pago' => $d['metodo_pago'], 'efectivo_recibido' => $d['metodo_pago'] === 'efectivo' ? $d['efectivo_recibido'] : null, 'cambio' => $d['metodo_pago'] === 'efectivo' ? round((float) $d['efectivo_recibido'] - $total, 2) : null, 'datos_emisor' => $e->only(['nombre', 'razon_social', 'rtn', 'direccion', 'telefono', 'email', 'logo']), 'estado' => 'confirmada']);
                $s->save();
                $allocated = 0; $detailsTotal = 0; $targetDetailsTotal = round($lineNet - $general, 2);
                foreach ($items as $position => $i) { $share = $position === array_key_last($items) ? round($general - $allocated, 2) : round($lineNet ? $general * $i['net'] / $lineNet : 0, 2); $detailTotal = round($i['net'] - $share, 2); if ($position === array_key_last($items)) { $detailTotal = round($targetDetailsTotal - $detailsTotal, 2); $share = round($i['net'] - $detailTotal, 2); } $allocated += $share; $detailsTotal += $detailTotal; $this->detail($s, $i, $share, $detailTotal, $a); }
                $this->audit($a, $s, 'crear', 'Venta confirmada.');
                return $s->load('detalles');
            });
        } catch (QueryException $e) {
            if ($key !== '' && $this->uniqueConflict($e)) { $existing = $this->existing($a, $key); if ($existing) return $this->sameOperation($existing, $fingerprint); }
            throw $e;
        }
    }

    public function registrarCotizacion(Cotizacion $quote, array $payment, User $actor, bool $canDiscount, bool $canSeeCosts): Venta
    {
        return DB::transaction(function () use ($quote, $payment, $actor, $canDiscount, $canSeeCosts) {
            $locked = Cotizacion::where('empresa_id', $actor->empresa_id)->with('detalles')->lockForUpdate()->findOrFail($quote->id);
            if ($locked->estado !== 'aceptada' || Carbon::now('America/Tegucigalpa')->toDateString() > $locked->fecha_vencimiento->toDateString()) throw new LogicException('La cotización no está aceptada o vigente.');
            if ($locked->venta()->exists()) throw new LogicException('La cotización ya fue convertida.');
            $data = ['cliente_id' => $locked->cliente_id, 'nombre_cliente' => $locked->nombre_cliente, 'telefono_cliente' => $locked->telefono_cliente, 'rtn_cliente' => $locked->rtn_cliente, 'metodo_pago' => $payment['metodo_pago'], 'efectivo_recibido' => $payment['efectivo_recibido'] ?? null, 'detalles' => $locked->detalles->map(fn ($d) => ['producto_id' => $d->producto_id, 'presentacion_id' => $d->presentacion_id, 'cantidad' => $d->cantidad])->all()];
            $agreed = $locked->detalles->map(fn ($d) => ['price' => (float) $d->precio_unitario, 'discount' => (float) $d->descuento])->all();
            $sale = $this->registrar($data, $actor, $canDiscount, $canSeeCosts, $agreed, $locked->id);
            $locked->forceFill(['estado' => 'convertida'])->save();
            return $sale;
        });
    }

    public function anular(Venta $sale, string $reason, User $a): Venta
    {
        return DB::transaction(function () use ($sale, $reason, $a) {
            $sale = Venta::where('empresa_id', $a->empresa_id)->with('detalles')->lockForUpdate()->findOrFail($sale->id);
            if ($sale->estado !== 'confirmada') throw new LogicException('La venta ya fue anulada.');
            foreach ($sale->detalles as $d) { $p = Producto::where('empresa_id', $a->empresa_id)->lockForUpdate()->findOrFail($d->producto_id); $old = (float) $p->stock_actual; $new = round($old + (float) $d->cantidad_base, 3); $p->forceFill(['stock_actual' => $new])->save(); $this->movement($a, $p, $d->cantidad_base, $old, $new, $d->costo_unitario, $d->id, 'venta_anulada', $sale->numero_venta); }
            $sale->forceFill(['estado' => 'anulada', 'motivo_anulacion' => $reason, 'anulado_por' => $a->id, 'fecha_anulacion' => now()])->save();
            $this->audit($a, $sale, 'anular', 'Venta anulada y existencias reintegradas.');
            return $sale;
        });
    }

    private function existing(User $a, string $key): ?Venta { return Venta::withTrashed()->where('empresa_id', $a->empresa_id)->where('idempotency_key', $key)->lockForUpdate()->first(); }
    private function sameOperation(Venta $sale, ?string $fingerprint): Venta { if ($sale->idempotency_fingerprint !== $fingerprint) throw new LogicException('La clave de operación ya fue usada con datos diferentes.'); return $sale->load('detalles'); }
    private function fingerprint(array $d, ?array $agreed, ?int $quoteId): string { unset($d['idempotency_key']); return hash('sha256', json_encode(['data' => $this->normalize($d), 'agreed' => $this->normalize($agreed), 'quote_id' => $quoteId], JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION)); }
    private function normalize(mixed $value): mixed { if (!is_array($value)) return $value; if (array_is_list($value)) return array_map(fn ($item) => $this->normalize($item), $value); ksort($value); return array_map(fn ($item) => $this->normalize($item), $value); }
    private function uniqueConflict(QueryException $e): bool { return $e->getCode() === '23000' || str_contains(strtolower($e->getMessage()), 'unique'); }
    private function detail(Venta $s, array $i, float $allocated, float $subtotal, User $a): void { $d = new DetalleVenta; $d->forceFill(['venta_id' => $s->id, 'producto_id' => $i['p']->id, 'presentacion_id' => $i['pr']?->id, 'nombre_producto' => $i['p']->nombre, 'nombre_presentacion' => $i['pr']?->nombre ?? 'Unidad', 'cantidad' => $i['qty'], 'unidades_equivalentes' => $i['eq'], 'cantidad_base' => $i['base'], 'precio_unitario' => $i['price'], 'costo_unitario' => $i['cost'], 'descuento' => round($i['disc'] + $allocated, 2), 'subtotal' => $subtotal]); $d->save(); $old = (float) $i['p']->stock_actual; $new = round($old - $i['base'], 3); $i['p']->forceFill(['stock_actual' => $new])->save(); $this->movement($a, $i['p'], $i['base'], $old, $new, $i['cost'], $d->id, 'venta', $s->numero_venta); }
    private function movement(User $a, Producto $p, float $qty, float $old, float $new, float $cost, int $detail, string $type, string $number): void { $m = new MovimientoInventario; $m->forceFill(['empresa_id' => $a->empresa_id, 'producto_id' => $p->id, 'user_id' => $a->id, 'detalle_venta_id' => $detail, 'tipo_movimiento' => $type, 'cantidad' => $qty, 'stock_anterior' => $old, 'stock_resultante' => $new, 'costo_unitario' => $cost, 'motivo' => ($type === 'venta' ? 'Salida por venta ' : 'Reversión de venta ') . $number]); $m->save(); }
    private function discount(?string $type, mixed $value, float $base): float { $value = (float) $value; if ($value < 0) throw new LogicException('El descuento no puede ser negativo.'); if (!$type || $value === 0) return 0; $amount = $type === 'porcentaje' ? round($base * $value / 100, 2) : round($value, 2); if (($type === 'porcentaje' && $value > 100) || $amount > $base) throw new LogicException('El descuento supera el importe permitido.'); return $amount; }
    private function hasDiscount(array $d): bool { return (float) ($d['descuento_valor'] ?? 0) > 0 || collect($d['detalles'] ?? [])->contains(fn ($r) => (float) ($r['descuento_valor'] ?? 0) > 0); }
    private function payment(array $d): void { if ($d['metodo_pago'] === 'efectivo' && (float) ($d['efectivo_recibido'] ?? 0) <= 0) throw new LogicException('Indica el efectivo recibido.'); }
    private function client(array $d, User $a): ?Cliente { return empty($d['cliente_id']) ? null : Cliente::where('empresa_id', $a->empresa_id)->where('estado', true)->findOrFail($d['cliente_id']); }
    private function presentation(Producto $p, mixed $id): ?PresentacionProducto { return $id ? PresentacionProducto::where('producto_id', $p->id)->where('estado', true)->findOrFail($id) : null; }
    private function number(int $id): string { return 'V-' . str_pad((string) (Venta::where('empresa_id', $id)->lockForUpdate()->count() + 1), 6, '0', STR_PAD_LEFT); }
    private function warning(array $items, float $general, float $net, array $d, User $a, bool $canSee): void { if (!$canSee || $a->rol !== 'admin' || !$items) return; foreach ($items as $i) { $share = $net > 0 ? $general * $i['net'] / $net : 0; $final = ($i['net'] - $share) / max($i['base'], .0001); if ($final < $i['cost'] && !($d['confirmar_precio_bajo_costo'] ?? false)) throw new LogicException('Confirma la venta con precio inferior al costo.'); } }
    private function audit(User $a, Venta $s, string $action, string $text): void { (new Bitacora)->forceFill(['empresa_id' => $a->empresa_id, 'user_id' => $a->id, 'modulo' => 'ventas_caja_cotizaciones', 'accion' => $action, 'entidad' => 'Venta', 'registro_id' => $s->id, 'descripcion' => $text])->save(); }
}
