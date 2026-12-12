<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Proveedor extends ModelBase
{
    protected $table = 'proveedores';

    protected $fillable = ['nombre_comercial', 'rtn', 'contacto', 'telefono', 'email', 'direccion'];

    protected function casts(): array
    {
        return ['estado' => 'boolean'];
    }
    public function empresa(){ return $this->belongsTo(Empresa::class,'empresa_id'); }
    public function compras(){ return $this->hasMany(Compra::class,'proveedor_id'); }

    protected function validarEliminacion(): void
    {
        if ($this->compras()->withTrashed()->exists()) {
            throw new \LogicException('El proveedor conserva compras y debe desactivarse.');
        }
    }
}
