<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $table = 'users';

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'estado' => 'boolean',
            'empresa_id' => 'integer',
            'created_by' => 'integer',
            'updated_by' => 'integer',
            'deleted_by' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    public function empresa(){ return $this->belongsTo(Empresa::class,'empresa_id'); }
    public function empleado(){ return $this->hasOne(Empleado::class,'user_id'); }
    public function usuarioPermisos(): HasMany
    {
        return $this->hasMany(UsuarioPermiso::class, 'user_id');
    }

    public function permisos(): BelongsToMany
    {
        return $this->belongsToMany(Permiso::class, 'usuario_permiso', 'user_id', 'permiso_id')
            ->withPivot('permitido')
            ->withTimestamps()
            ->wherePivotNull('deleted_at');
    }

    public function compras(){ return $this->hasMany(Compra::class,'user_id'); }
    public function ventas(){ return $this->hasMany(Venta::class,'user_id'); }
    public function cotizaciones(){ return $this->hasMany(Cotizacion::class,'user_id'); }
    public function nominas(){ return $this->hasMany(Nomina::class,'user_id'); }
    public function gastos(){ return $this->hasMany(Gasto::class,'user_id'); }
    public function bitacoras(){ return $this->hasMany(Bitacora::class,'user_id'); }
    public function movimientosInventario(){ return $this->hasMany(MovimientoInventario::class,'user_id'); }
    public function movimientosCaja(){ return $this->hasMany(MovimientoCaja::class,'user_id'); }
    public function cajasAbiertas(){ return $this->hasMany(Caja::class,'usuario_apertura_id'); }
    public function cajasCerradas(){ return $this->hasMany(Caja::class,'usuario_cierre_id'); }
    public function ventasAnuladas(){ return $this->hasMany(Venta::class,'anulado_por'); }
    public function comprasAnuladas(){ return $this->hasMany(Compra::class,'anulado_por'); }
    public function nominasAnuladas(){ return $this->hasMany(Nomina::class,'anulado_por'); }
    public function gastosAnulados(){ return $this->hasMany(Gasto::class,'anulado_por'); }
}
