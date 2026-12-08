<?php

namespace App\Models;

use App\Models\Concerns\ImmutableHistory;
use Illuminate\Database\Eloquent\Model;

class Bitacora extends ModelBase
{
    use ImmutableHistory;
    protected $table = 'bitacoras';

    protected $fillable = ['modulo', 'accion', 'entidad', 'registro_id', 'descripcion', 'datos_anteriores', 'datos_nuevos'];

    protected function casts(): array
    {
        return ['datos_anteriores' => 'array', 'datos_nuevos' => 'array'];
    }
    public function empresa(){ return $this->belongsTo(Empresa::class,'empresa_id'); }
    public function usuario(){ return $this->belongsTo(User::class,'user_id'); }
}
