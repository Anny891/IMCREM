<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmpresaModulo extends Model
{
    protected $table = 'empresa_modulo';

    protected $fillable = ['habilitado'];

    protected function casts(): array
    {
        return ['habilitado' => 'boolean'];
    }
}
