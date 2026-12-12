<?php

namespace App\Models;

use App\Models\Concerns\ProtectsTransactionDetails;
use Illuminate\Database\Eloquent\Model;

class DetalleCotizacion extends ModelBase
{
    use ProtectsTransactionDetails;
    protected $table = 'detalle_cotizaciones';

    protected $fillable = ['nombre_producto', 'nombre_presentacion', 'cantidad', 'unidades_equivalentes', 'cantidad_base', 'precio_unitario', 'costo_unitario_estimado', 'descuento', 'subtotal'];

    protected function casts(): array
    {
        return ['cantidad' => 'decimal:3', 'unidades_equivalentes' => 'decimal:3', 'cantidad_base' => 'decimal:3', 'precio_unitario' => 'decimal:2', 'costo_unitario_estimado' => 'decimal:4', 'descuento' => 'decimal:2', 'subtotal' => 'decimal:2'];
    }
    public function cotizacion(){ return $this->belongsTo(Cotizacion::class,'cotizacion_id'); }
    public function producto(){ return $this->belongsTo(Producto::class,'producto_id'); }
    public function presentacion(){ return $this->belongsTo(PresentacionProducto::class,'presentacion_id'); }
}
