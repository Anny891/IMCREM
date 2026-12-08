<?php

namespace App\Models;

use App\Models\Concerns\ImmutableHistory;
use Illuminate\Database\Eloquent\Model;

class MovimientoCaja extends ModelBase
{
    use ImmutableHistory;
    protected $table = 'movimientos_caja';

    protected $fillable = ['tipo', 'concepto', 'monto'];

    protected function casts(): array
    {
        return ['monto' => 'decimal:2'];
    }
    public function caja(){ return $this->belongsTo(Caja::class,'caja_id'); }
    public function usuario(){ return $this->belongsTo(User::class,'user_id'); }
    public function compra(){ return $this->belongsTo(Compra::class,'compra_id'); }
    public function gasto(){ return $this->belongsTo(Gasto::class,'gasto_id'); }
    public function nomina(){ return $this->belongsTo(Nomina::class,'nomina_id'); }
    public function venta(){ return $this->belongsTo(Venta::class,'venta_id'); }
}
