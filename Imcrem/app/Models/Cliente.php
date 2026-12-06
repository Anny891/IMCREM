<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cliente extends Model
{
    protected $table = 'clientes';

    protected $fillable = ['nombre', 'dni', 'rtn', 'telefono', 'email', 'direccion', 'clasificacion'];

    protected function casts(): array
    {
        return ['estado' => 'boolean'];
    }
}
