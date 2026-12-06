<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MovimientoInventario extends Model
{
    protected $table = 'movimientos_inventario';

    protected $fillable = ['tipo_movimiento', 'cantidad', 'stock_anterior', 'stock_resultante', 'costo_unitario', 'motivo'];

    protected function casts(): array
    {
        return ['cantidad' => 'integer', 'stock_anterior' => 'integer', 'stock_resultante' => 'integer', 'costo_unitario' => 'decimal:4'];
    }
}
