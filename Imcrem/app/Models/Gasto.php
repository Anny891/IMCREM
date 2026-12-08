<?php

namespace App\Models;

use App\Models\Concerns\ProtectsTransactions;
use Illuminate\Database\Eloquent\Model;

class Gasto extends ModelBase
{
    use ProtectsTransactions;
    protected $table = 'gastos';

    protected $fillable = ['concepto', 'monto', 'fecha', 'metodo_pago'];

    protected function casts(): array
    {
        return ['monto' => 'decimal:2', 'fecha' => 'datetime', 'fecha_anulacion' => 'datetime'];
    }
    public function empresa(){ return $this->belongsTo(Empresa::class,'empresa_id'); }
    public function usuario(){ return $this->belongsTo(User::class,'user_id'); }
    public function usuarioAnulacion(){ return $this->belongsTo(User::class,'anulado_por'); }
    public function movimientosCaja(){ return $this->hasMany(MovimientoCaja::class,'gasto_id'); }
}
