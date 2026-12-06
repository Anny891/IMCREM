<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cotizacion extends Model
{
    protected $table = 'cotizaciones';

    protected $fillable = ['numero_cotizacion', 'nombre_cliente', 'telefono_cliente', 'rtn_cliente', 'fecha', 'fecha_vencimiento', 'token_publico', 'fecha_aceptacion', 'observaciones'];

    protected function casts(): array
    {
        return ['fecha' => 'datetime', 'fecha_vencimiento' => 'date', 'fecha_aceptacion' => 'datetime', 'subtotal' => 'decimal:2', 'descuento' => 'decimal:2', 'total' => 'decimal:2'];
    }
}
