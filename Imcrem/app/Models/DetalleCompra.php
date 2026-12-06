<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetalleCompra extends Model
{
    protected $table = 'detalle_compras';

    protected $fillable = ['nombre_presentacion', 'cantidad', 'unidades_equivalentes', 'cantidad_base', 'costo_presentacion', 'costo_unitario', 'subtotal'];

    protected function casts(): array
    {
        return ['cantidad' => 'integer', 'unidades_equivalentes' => 'integer', 'cantidad_base' => 'integer', 'costo_presentacion' => 'decimal:4', 'costo_unitario' => 'decimal:4', 'subtotal' => 'decimal:2'];
    }
}
