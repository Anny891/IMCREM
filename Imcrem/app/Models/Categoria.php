<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Categoria extends ModelBase
{
    protected $table = 'categorias';

    protected $fillable = ['nombre', 'descripcion'];

    protected function casts(): array
    {
        return ['estado' => 'boolean'];
    }
    public function empresa(){ return $this->belongsTo(Empresa::class,'empresa_id'); }
    public function productos(){ return $this->hasMany(Producto::class,'categoria_id'); }

    protected function validarEliminacion(): void
    {
        if ($this->productos()->withTrashed()->exists()) {
            throw new \LogicException('No se puede eliminar una categoría con productos relacionados.');
        }
    }
}
