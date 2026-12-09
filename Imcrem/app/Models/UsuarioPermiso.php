<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsuarioPermiso extends ModelBase
{
    protected $table = 'usuario_permiso';

    protected $fillable = [
        'user_id',
        'permiso_id',
        'permitido',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'permiso_id' => 'integer',
            'permitido' => 'boolean',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function permiso(): BelongsTo
    {
        return $this->belongsTo(Permiso::class, 'permiso_id');
    }
}
