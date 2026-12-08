<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cotizacion extends ModelBase
{
    protected $table = 'cotizaciones';

    protected $fillable = ['numero_cotizacion', 'nombre_cliente', 'telefono_cliente', 'rtn_cliente', 'fecha', 'fecha_vencimiento', 'token_publico', 'fecha_aceptacion', 'observaciones'];

    protected function casts(): array
    {
        return ['fecha' => 'datetime', 'fecha_vencimiento' => 'date', 'fecha_aceptacion' => 'datetime', 'subtotal' => 'decimal:2', 'descuento' => 'decimal:2', 'total' => 'decimal:2'];
    }
    public function empresa(){ return $this->belongsTo(Empresa::class,'empresa_id'); }
    public function cliente(){ return $this->belongsTo(Cliente::class,'cliente_id'); }
    public function usuario(){ return $this->belongsTo(User::class,'user_id'); }
    public function detalles(){ return $this->hasMany(DetalleCotizacion::class,'cotizacion_id'); }
    public function productos(){ return $this->belongsToMany(Producto::class,'detalle_cotizaciones','cotizacion_id','producto_id')->withPivot(['presentacion_id','cantidad','cantidad_base','precio_unitario','costo_unitario_estimado','descuento','subtotal'])->withTimestamps()->wherePivotNull('deleted_at'); }
    public function venta(){ return $this->hasOne(Venta::class,'cotizacion_id'); }
}
