<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Proveedor extends Model
{
    protected $table = 'proveedores';

    protected $fillable = ['nombre_comercial', 'rtn', 'contacto', 'telefono', 'email', 'direccion'];

    protected function casts(): array
    {
        return ['estado' => 'boolean'];
    }
}
