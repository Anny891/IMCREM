<?php

namespace App\Models;

use App\Models\Concerns\ProtectsTransactions;
use Illuminate\Database\Eloquent\Model;

class Venta extends ModelBase
{
    use ProtectsTransactions;
    protected $table = 'ventas';

    protected $fillable = ['numero_venta', 'fecha', 'nombre_cliente', 'rtn_cliente', 'telefono_cliente', 'metodo_pago', 'efectivo_recibido', 'cambio', 'datos_emisor', 'motivo_anulacion'];

    protected function casts(): array
    {
        return ['fecha' => 'datetime', 'fecha_anulacion' => 'datetime', 'subtotal' => 'decimal:2', 'descuento' => 'decimal:2', 'total' => 'decimal:2', 'efectivo_recibido' => 'decimal:2', 'cambio' => 'decimal:2', 'datos_emisor' => 'array'];
    }
    public function empresa(){ return $this->belongsTo(Empresa::class,'empresa_id'); }
    public function cliente(){ return $this->belongsTo(Cliente::class,'cliente_id'); }
    public function usuario(){ return $this->belongsTo(User::class,'user_id'); }
    public function usuarioAnulacion(){ return $this->belongsTo(User::class,'anulado_por'); }
    public function caja(){ return $this->belongsTo(Caja::class,'caja_id'); }
    public function cotizacion(){ return $this->belongsTo(Cotizacion::class,'cotizacion_id'); }
    public function detalles(){ return $this->hasMany(DetalleVenta::class,'venta_id'); }
    public function productos(){ return $this->belongsToMany(Producto::class,'detalle_ventas','venta_id','producto_id')->withPivot(['presentacion_id','cantidad','cantidad_base','precio_unitario','costo_unitario','descuento','subtotal'])->withTimestamps()->wherePivotNull('deleted_at'); }
    public function movimientosCaja(){ return $this->hasMany(MovimientoCaja::class,'venta_id'); }
}
