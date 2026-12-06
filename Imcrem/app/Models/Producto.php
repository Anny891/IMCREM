<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    protected $table = 'productos';

    protected $fillable = ['codigo', 'codigo_barras', 'nombre', 'descripcion', 'marca', 'marca_slug', 'unidad_medida', 'precio_venta', 'imagen'];

    protected function casts(): array
    {
        return ['costo_promedio' => 'decimal:4', 'precio_venta' => 'decimal:2', 'stock_actual' => 'integer', 'stock_minimo' => 'integer', 'visible_catalogo' => 'boolean', 'estado' => 'boolean'];
    }
}
