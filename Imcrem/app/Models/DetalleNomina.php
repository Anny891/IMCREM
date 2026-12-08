<?php

namespace App\Models;

use App\Models\Concerns\ProtectsTransactionDetails;
use Illuminate\Database\Eloquent\Model;

class DetalleNomina extends ModelBase
{
    use ProtectsTransactionDetails;
    protected $table = 'detalle_nominas';

    protected $fillable = ['salario_periodo', 'bonificaciones', 'deducciones', 'total_neto', 'observaciones'];

    protected function casts(): array
    {
        return ['salario_periodo' => 'decimal:2', 'bonificaciones' => 'decimal:2', 'deducciones' => 'decimal:2', 'total_neto' => 'decimal:2'];
    }
    public function nomina(){ return $this->belongsTo(Nomina::class,'nomina_id'); }
    public function empleado(){ return $this->belongsTo(Empleado::class,'empleado_id'); }
}
