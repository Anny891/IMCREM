<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Empresa extends Model
{
    protected $table = 'empresas';

    protected $fillable = ['nombre', 'razon_social', 'rtn', 'rubro', 'departamento', 'municipio', 'direccion', 'telefono', 'whatsapp', 'email', 'logo', 'slug'];

    protected function casts(): array
    {
        return ['catalogo_activo' => 'boolean', 'control_caja' => 'boolean', 'estado' => 'boolean'];
    }
}
