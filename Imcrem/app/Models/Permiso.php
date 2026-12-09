<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Permiso extends ModelBase
{
    protected $table = 'permisos';

    protected $fillable = [
        'modulo_id',
        'codigo',
        'nombre',
        'descripcion',
        'predeterminado_empleado',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'modulo_id' => 'integer',
            'predeterminado_empleado' => 'boolean',
            'estado' => 'boolean',
        ];
    }

    public function modulo(): BelongsTo
    {
        return $this->belongsTo(Modulo::class, 'modulo_id');
    }

    public function usuarioPermisos(): HasMany
    {
        return $this->hasMany(UsuarioPermiso::class, 'permiso_id');
    }

    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'usuario_permiso', 'permiso_id', 'user_id')
            ->withPivot('permitido')
            ->withTimestamps()
            ->wherePivotNull('deleted_at');
    }
}
