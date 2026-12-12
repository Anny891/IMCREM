<?php

namespace App\Models;

use App\Models\Concerns\ProtectsTransactionDetails;
use Illuminate\Database\Eloquent\Model;

class DetalleCompra extends ModelBase
{
    use ProtectsTransactionDetails;
    protected $table = 'detalle_compras';

    protected $fillable = ['nombre_producto', 'nombre_presentacion', 'cantidad', 'unidades_equivalentes', 'cantidad_base', 'costo_presentacion', 'costo_unitario', 'subtotal'];

    protected function casts(): array
    {
        return ['cantidad' => 'decimal:3', 'unidades_equivalentes' => 'decimal:3', 'cantidad_base' => 'decimal:3', 'costo_presentacion' => 'decimal:4', 'costo_unitario' => 'decimal:4', 'subtotal' => 'decimal:2'];
    }
    public function compra(){ return $this->belongsTo(Compra::class,'compra_id'); }
    public function producto(){ return $this->belongsTo(Producto::class,'producto_id'); }
    public function presentacion(){ return $this->belongsTo(PresentacionProducto::class,'presentacion_id'); }
    public function movimientosInventario(){ return $this->hasMany(MovimientoInventario::class,'detalle_compra_id'); }
}
