<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Venta extends Model
{
    protected $table = 'ventas';

    protected $fillable = ['numero_venta', 'fecha', 'nombre_cliente', 'rtn_cliente', 'telefono_cliente', 'metodo_pago', 'efectivo_recibido', 'cambio', 'datos_emisor', 'motivo_anulacion'];

    protected function casts(): array
    {
        return ['fecha' => 'datetime', 'subtotal' => 'decimal:2', 'descuento' => 'decimal:2', 'total' => 'decimal:2', 'efectivo_recibido' => 'decimal:2', 'cambio' => 'decimal:2', 'datos_emisor' => 'array'];
    }
}
