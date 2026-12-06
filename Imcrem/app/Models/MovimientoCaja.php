<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MovimientoCaja extends Model
{
    protected $table = 'movimientos_caja';

    protected $fillable = ['tipo', 'concepto', 'monto'];

    protected function casts(): array
    {
        return ['monto' => 'decimal:2'];
    }
}
