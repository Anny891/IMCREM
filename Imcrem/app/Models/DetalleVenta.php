<?php

namespace App\Models;

use App\Models\Concerns\ProtectsTransactionDetails;
use Illuminate\Database\Eloquent\Model;

class DetalleVenta extends ModelBase
{
    use ProtectsTransactionDetails;
    protected $table = 'detalle_ventas';

    protected $fillable = ['nombre_producto', 'nombre_presentacion', 'cantidad', 'unidades_equivalentes', 'cantidad_base', 'precio_unitario', 'costo_unitario', 'descuento', 'subtotal'];

    protected function casts(): array
    {
        return ['cantidad' => 'decimal:3', 'unidades_equivalentes' => 'decimal:3', 'cantidad_base' => 'decimal:3', 'precio_unitario' => 'decimal:2', 'costo_unitario' => 'decimal:4', 'descuento' => 'decimal:2', 'subtotal' => 'decimal:2'];
    }
    public function venta(){ return $this->belongsTo(Venta::class,'venta_id'); }
    public function producto(){ return $this->belongsTo(Producto::class,'producto_id'); }
    public function presentacion(){ return $this->belongsTo(PresentacionProducto::class,'presentacion_id'); }
    public function movimientosInventario(){ return $this->hasMany(MovimientoInventario::class,'detalle_venta_id'); }
}
