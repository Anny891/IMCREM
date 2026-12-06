<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Nomina extends Model
{
    protected $table = 'nominas';

    protected $fillable = ['numero_nomina', 'periodo_inicio', 'periodo_fin', 'fecha_pago', 'metodo_pago'];

    protected function casts(): array
    {
        return ['periodo_inicio' => 'date', 'periodo_fin' => 'date', 'fecha_pago' => 'datetime', 'total_salarios' => 'decimal:2', 'total_bonificaciones' => 'decimal:2', 'total_deducciones' => 'decimal:2', 'total_pagar' => 'decimal:2'];
    }
}
