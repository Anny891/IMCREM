<?php

namespace App\Models;

use App\Models\Concerns\ProtectsTransactions;
use Illuminate\Database\Eloquent\Model;

class Caja extends ModelBase
{
    use ProtectsTransactions;
    protected $table = 'cajas';

    protected $fillable = ['fecha_apertura', 'fecha_cierre', 'efectivo_inicial', 'efectivo_esperado', 'efectivo_contado', 'diferencia', 'observaciones'];

    protected function casts(): array
    {
        return ['fecha_apertura' => 'datetime', 'fecha_cierre' => 'datetime', 'efectivo_inicial' => 'decimal:2', 'efectivo_esperado' => 'decimal:2', 'efectivo_contado' => 'decimal:2', 'diferencia' => 'decimal:2'];
    }
    public function empresa(){ return $this->belongsTo(Empresa::class,'empresa_id'); }
    public function usuarioApertura(){ return $this->belongsTo(User::class,'usuario_apertura_id'); }
    public function usuarioCierre(){ return $this->belongsTo(User::class,'usuario_cierre_id'); }
    public function ventas(){ return $this->hasMany(Venta::class,'caja_id'); }
    public function movimientos(){ return $this->hasMany(MovimientoCaja::class,'caja_id'); }
}
