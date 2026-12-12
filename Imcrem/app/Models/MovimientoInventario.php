<?php

namespace App\Models;

use App\Models\Concerns\ImmutableHistory;
use Illuminate\Database\Eloquent\Model;

class MovimientoInventario extends ModelBase
{
    use ImmutableHistory;
    protected $table = 'movimientos_inventario';

    protected $fillable = ['tipo_movimiento', 'cantidad', 'stock_anterior', 'stock_resultante', 'costo_unitario', 'motivo'];

    protected function casts(): array
    {
        return ['cantidad' => 'decimal:3', 'stock_anterior' => 'decimal:3', 'stock_resultante' => 'decimal:3', 'costo_unitario' => 'decimal:4'];
    }
    public function empresa(){ return $this->belongsTo(Empresa::class,'empresa_id'); }
    public function producto(){ return $this->belongsTo(Producto::class,'producto_id'); }
    public function usuario(){ return $this->belongsTo(User::class,'user_id'); }
    public function detalleCompra(){ return $this->belongsTo(DetalleCompra::class,'detalle_compra_id'); }
    public function detalleVenta(){ return $this->belongsTo(DetalleVenta::class,'detalle_venta_id'); }
}
