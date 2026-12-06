<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Empleado extends Model
{
    protected $table = 'empleados';

    protected $fillable = ['dni', 'nombre', 'telefono', 'email', 'direccion', 'cargo', 'fecha_contratacion', 'salario_base', 'frecuencia_pago'];

    protected function casts(): array
    {
        return ['fecha_contratacion' => 'date', 'salario_base' => 'decimal:2', 'estado' => 'boolean'];
    }
}
