<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetalleCotizacion extends Model
{
    protected $table = 'detalle_cotizaciones';

    protected $fillable = ['nombre_producto', 'nombre_presentacion', 'cantidad', 'unidades_equivalentes', 'cantidad_base', 'precio_unitario', 'costo_unitario_estimado', 'descuento', 'subtotal'];

    protected function casts(): array
    {
        return ['cantidad' => 'integer', 'unidades_equivalentes' => 'integer', 'cantidad_base' => 'integer', 'precio_unitario' => 'decimal:2', 'costo_unitario_estimado' => 'decimal:4', 'descuento' => 'decimal:2', 'subtotal' => 'decimal:2'];
    }
}
