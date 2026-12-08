<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Empresa extends ModelBase
{
    protected $table = 'empresas';

    protected $fillable = ['nombre', 'razon_social', 'rtn', 'rubro', 'departamento', 'municipio', 'direccion', 'telefono', 'whatsapp', 'email', 'logo', 'slug'];

    protected function casts(): array
    {
        return ['catalogo_activo' => 'boolean', 'control_caja' => 'boolean', 'estado' => 'boolean'];
    }
    public function usuarios(){ return $this->hasMany(User::class,'empresa_id'); }
    public function empleados(){ return $this->hasMany(Empleado::class,'empresa_id'); }
    public function clientes(){ return $this->hasMany(Cliente::class,'empresa_id'); }
    public function categorias(){ return $this->hasMany(Categoria::class,'empresa_id'); }
    public function productos(){ return $this->hasMany(Producto::class,'empresa_id'); }
    public function proveedores(){ return $this->hasMany(Proveedor::class,'empresa_id'); }
    public function compras(){ return $this->hasMany(Compra::class,'empresa_id'); }
    public function ventas(){ return $this->hasMany(Venta::class,'empresa_id'); }
    public function nominas(){ return $this->hasMany(Nomina::class,'empresa_id'); }
    public function cajas(){ return $this->hasMany(Caja::class,'empresa_id'); }
    public function cotizaciones(){ return $this->hasMany(Cotizacion::class,'empresa_id'); }
    public function gastos(){ return $this->hasMany(Gasto::class,'empresa_id'); }
    public function bitacoras(){ return $this->hasMany(Bitacora::class,'empresa_id'); }
    public function movimientosInventario(){ return $this->hasMany(MovimientoInventario::class,'empresa_id'); }
    public function empresaModulos(){ return $this->hasMany(EmpresaModulo::class,'empresa_id'); }
    public function modulos(){ return $this->belongsToMany(Modulo::class,'empresa_modulo','empresa_id','modulo_id')->withPivot(['habilitado','deleted_at'])->withTimestamps()->wherePivotNull('deleted_at'); }
}
