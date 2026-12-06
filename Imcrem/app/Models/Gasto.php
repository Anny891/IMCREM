<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Gasto extends Model
{
    protected $table = 'gastos';

    protected $fillable = ['concepto', 'monto', 'fecha', 'metodo_pago'];

    protected function casts(): array
    {
        return ['monto' => 'decimal:2', 'fecha' => 'datetime'];
    }
}
