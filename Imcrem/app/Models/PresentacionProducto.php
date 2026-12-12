<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PresentacionProducto extends ModelBase
{
    protected $table = 'presentaciones_productos';

    protected $fillable = ['nombre', 'unidades_equivalentes', 'precio_venta'];

    protected function casts(): array
    {
        return ['unidades_equivalentes' => 'decimal:3', 'precio_venta' => 'decimal:2', 'estado' => 'boolean'];
    }
    public function producto(){ return $this->belongsTo(Producto::class,'producto_id'); }
    public function detalleCompras(){ return $this->hasMany(DetalleCompra::class,'presentacion_id'); }
    public function detalleVentas(){ return $this->hasMany(DetalleVenta::class,'presentacion_id'); }
    public function detalleCotizaciones(){ return $this->hasMany(DetalleCotizacion::class,'presentacion_id'); }

    protected function validarEliminacion(): void
    {
        if ($this->detalleCompras()->withTrashed()->exists() || $this->detalleVentas()->withTrashed()->exists() || $this->detalleCotizaciones()->withTrashed()->exists()) {
            throw new \LogicException('La presentación conserva historial y debe desactivarse.');
        }
    }
}
