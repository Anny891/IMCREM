<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Caja extends Model
{
    protected $table = 'cajas';

    protected $fillable = ['fecha_apertura', 'fecha_cierre', 'efectivo_inicial', 'efectivo_esperado', 'efectivo_contado', 'diferencia', 'observaciones'];

    protected function casts(): array
    {
        return ['fecha_apertura' => 'datetime', 'fecha_cierre' => 'datetime', 'efectivo_inicial' => 'decimal:2', 'efectivo_esperado' => 'decimal:2', 'efectivo_contado' => 'decimal:2', 'diferencia' => 'decimal:2'];
    }
}
