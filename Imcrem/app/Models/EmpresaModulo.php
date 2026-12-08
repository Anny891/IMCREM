<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmpresaModulo extends ModelBase
{
    protected $table = 'empresa_modulo';

    protected $fillable = ['habilitado'];

    protected function casts(): array
    {
        return ['habilitado' => 'boolean'];
    }
    public function empresa(){ return $this->belongsTo(Empresa::class,'empresa_id'); }
    public function modulo(){ return $this->belongsTo(Modulo::class,'modulo_id'); }
}
