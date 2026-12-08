<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Producto extends ModelBase
{
    protected $table = 'productos';

    protected $fillable = ['codigo', 'codigo_barras', 'nombre', 'descripcion', 'marca', 'marca_slug', 'unidad_medida', 'precio_venta', 'imagen'];

    protected function casts(): array
    {
        return ['costo_promedio' => 'decimal:4', 'precio_venta' => 'decimal:2', 'stock_actual' => 'integer', 'stock_minimo' => 'integer', 'visible_catalogo' => 'boolean', 'estado' => 'boolean'];
    }
    public function empresa(){ return $this->belongsTo(Empresa::class,'empresa_id'); }
    public function categoria(){ return $this->belongsTo(Categoria::class,'categoria_id'); }
    public function presentaciones(){ return $this->hasMany(PresentacionProducto::class,'producto_id'); }
    public function detalleCompras(){ return $this->hasMany(DetalleCompra::class,'producto_id'); }
    public function detalleVentas(){ return $this->hasMany(DetalleVenta::class,'producto_id'); }
    public function detalleCotizaciones(){ return $this->hasMany(DetalleCotizacion::class,'producto_id'); }
    public function movimientosInventario(){ return $this->hasMany(MovimientoInventario::class,'producto_id'); }
    public function compras(){ return $this->belongsToMany(Compra::class,'detalle_compras','producto_id','compra_id')->withPivot(['presentacion_id','cantidad','cantidad_base','costo_presentacion','costo_unitario','subtotal','nombre_producto'])->withTimestamps()->wherePivotNull('deleted_at'); }
    public function ventas(){ return $this->belongsToMany(Venta::class,'detalle_ventas','producto_id','venta_id')->withPivot(['presentacion_id','cantidad','cantidad_base','precio_unitario','costo_unitario','descuento','subtotal'])->withTimestamps()->wherePivotNull('deleted_at'); }
    public function cotizaciones(){ return $this->belongsToMany(Cotizacion::class,'detalle_cotizaciones','producto_id','cotizacion_id')->withPivot(['presentacion_id','cantidad','cantidad_base','precio_unitario','costo_unitario_estimado','descuento','subtotal'])->withTimestamps()->wherePivotNull('deleted_at'); }
}
