<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Empleado extends ModelBase
{
    protected $table = 'empleados';

    protected $fillable = ['dni', 'nombre', 'telefono', 'email', 'direccion', 'cargo', 'fecha_contratacion', 'salario_base', 'frecuencia_pago'];

    protected function casts(): array
    {
        return ['fecha_contratacion' => 'date', 'salario_base' => 'decimal:2', 'estado' => 'boolean'];
    }
    public function empresa(){ return $this->belongsTo(Empresa::class,'empresa_id'); }
    public function usuario(){ return $this->belongsTo(User::class,'user_id')->withTrashed(); }
    public function detalleNominas(){ return $this->hasMany(DetalleNomina::class,'empleado_id'); }
    public function nominas(){ return $this->belongsToMany(Nomina::class,'detalle_nominas','empleado_id','nomina_id')->withPivot(['salario_periodo','bonificaciones','deducciones','total_neto'])->withTimestamps()->wherePivotNull('deleted_at'); }
}
