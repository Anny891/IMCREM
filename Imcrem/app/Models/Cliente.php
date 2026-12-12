<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cliente extends ModelBase
{
    protected $table = 'clientes';

    protected $fillable = ['nombre', 'dni', 'rtn', 'telefono', 'email', 'direccion', 'clasificacion'];

    protected function casts(): array
    {
        return ['estado' => 'boolean'];
    }
    public function empresa(){ return $this->belongsTo(Empresa::class,'empresa_id'); }
    public function ventas(){ return $this->hasMany(Venta::class,'cliente_id'); }
    public function cotizaciones(){ return $this->hasMany(Cotizacion::class,'cliente_id'); }
    protected function validarEliminacion(): void
    { if ($this->ventas()->withTrashed()->exists() || $this->cotizaciones()->withTrashed()->exists()) throw new \LogicException('El cliente conserva operaciones y debe desactivarse.'); }
}
