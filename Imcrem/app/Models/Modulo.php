<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Modulo extends ModelBase
{
    protected $table = 'modulos';

    protected $fillable = ['codigo', 'nombre', 'descripcion'];

    protected function casts(): array
    {
        return ['estado' => 'boolean'];
    }
    public function empresaModulos(): HasMany
    {
        return $this->hasMany(EmpresaModulo::class, 'modulo_id');
    }

    public function permisos(): HasMany
    {
        return $this->hasMany(Permiso::class, 'modulo_id');
    }

    public function empresas()
    {
        return $this->belongsToMany(Empresa::class, 'empresa_modulo', 'modulo_id', 'empresa_id')
            ->withPivot(['habilitado', 'deleted_at'])
            ->withTimestamps()
            ->wherePivotNull('deleted_at');
    }
}
