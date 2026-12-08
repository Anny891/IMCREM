<?php

namespace App\Models;

use App\Models\Concerns\ProtectsTransactions;
use Illuminate\Database\Eloquent\Model;

class Compra extends ModelBase
{
    use ProtectsTransactions;
    protected $table = 'compras';

    protected $fillable = ['numero_compra', 'numero_factura', 'fecha', 'metodo_pago', 'observaciones'];

    protected function casts(): array
    {
        return ['fecha' => 'datetime', 'fecha_anulacion' => 'datetime', 'total' => 'decimal:2'];
    }
    public function empresa(){ return $this->belongsTo(Empresa::class,'empresa_id'); }
    public function proveedor(){ return $this->belongsTo(Proveedor::class,'proveedor_id'); }
    public function usuario(){ return $this->belongsTo(User::class,'user_id'); }
    public function usuarioAnulacion(){ return $this->belongsTo(User::class,'anulado_por'); }
    public function detalles(){ return $this->hasMany(DetalleCompra::class,'compra_id'); }
    public function productos(){ return $this->belongsToMany(Producto::class,'detalle_compras','compra_id','producto_id')->withPivot(['presentacion_id','cantidad','cantidad_base','costo_presentacion','costo_unitario','subtotal','nombre_producto'])->withTimestamps()->wherePivotNull('deleted_at'); }
    public function movimientosCaja(){ return $this->hasMany(MovimientoCaja::class,'compra_id'); }
}
