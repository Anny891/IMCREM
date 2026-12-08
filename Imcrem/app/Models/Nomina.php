<?php

namespace App\Models;

use App\Models\Concerns\ProtectsTransactions;
use Illuminate\Database\Eloquent\Model;

class Nomina extends ModelBase
{
    use ProtectsTransactions;
    protected $table = 'nominas';

    protected $fillable = ['numero_nomina', 'periodo_inicio', 'periodo_fin', 'fecha_pago', 'metodo_pago'];

    protected function casts(): array
    {
        return ['periodo_inicio' => 'date', 'periodo_fin' => 'date', 'fecha_pago' => 'datetime', 'fecha_anulacion' => 'datetime', 'total_salarios' => 'decimal:2', 'total_bonificaciones' => 'decimal:2', 'total_deducciones' => 'decimal:2', 'total_pagar' => 'decimal:2'];
    }
    public function empresa(){ return $this->belongsTo(Empresa::class,'empresa_id'); }
    public function usuario(){ return $this->belongsTo(User::class,'user_id'); }
    public function usuarioAnulacion(){ return $this->belongsTo(User::class,'anulado_por'); }
    public function detalles(){ return $this->hasMany(DetalleNomina::class,'nomina_id'); }
    public function empleados(){ return $this->belongsToMany(Empleado::class,'detalle_nominas','nomina_id','empleado_id')->withPivot(['salario_periodo','bonificaciones','deducciones','total_neto'])->withTimestamps()->wherePivotNull('deleted_at'); }
    public function movimientosCaja(){ return $this->hasMany(MovimientoCaja::class,'nomina_id'); }
}
