<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PresentacionProducto extends Model
{
    protected $table = 'presentaciones_productos';

    protected $fillable = ['nombre', 'unidades_equivalentes', 'precio_venta'];

    protected function casts(): array
    {
        return ['unidades_equivalentes' => 'integer', 'precio_venta' => 'decimal:2', 'estado' => 'boolean'];
    }
}
