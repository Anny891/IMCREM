<?php

namespace App\Queries;

use App\Models\Empleado;
use App\Models\Empresa;
use App\Models\Modulo;
use App\Models\Permiso;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EmpleadoQuery
{
    public function listar(User $actor, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return Empleado::query()->with('usuario')
            ->where('empresa_id', $actor->empresa_id)
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w->where('nombre', 'like', "%{$term}%")->orWhere('dni', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")))
            ->when($filters['estado'] ?? null, fn ($q, $value) => $q->where('estado', (bool) $value))
            ->when($filters['cargo'] ?? null, fn ($q, $value) => $q->where('cargo', $value))
            ->when($filters['frecuencia_pago'] ?? null, fn ($q, $value) => $q->where('frecuencia_pago', $value))
            ->when(($filters['cuenta'] ?? '') !== '', fn ($q) => ($filters['cuenta'] === '1') ? $q->whereNotNull('user_id') : $q->whereNull('user_id'))
            ->latest('id')->paginate($perPage)->withQueryString();
    }

    public function indicadores(User $actor): array
    {
        $base = Empleado::where('empresa_id', $actor->empresa_id);
        return ['total' => (clone $base)->count(), 'activos' => (clone $base)->where('estado', true)->count(), 'inactivos' => (clone $base)->where('estado', false)->count(), 'con_cuenta' => (clone $base)->whereNotNull('user_id')->count()];
    }

    public function papelera(User $actor, int $perPage = 10): LengthAwarePaginator
    {
        return Empleado::onlyTrashed()->with('usuario')->where('empresa_id', $actor->empresa_id)->latest('deleted_at')->paginate($perPage)->withQueryString();
    }

    public function cargos(User $actor): array
    {
        return Empleado::where('empresa_id', $actor->empresa_id)->whereNotNull('cargo')->distinct()->orderBy('cargo')->pluck('cargo')->all();
    }

    public function permisos(User $actor, ?Empleado $empleado = null): array
    {
        $moduleIds = Empresa::find($actor->empresa_id)?->modulos()->where('habilitado', true)->pluck('modulos.id') ?? collect();
        $query = Permiso::with('modulo')->whereIn('modulo_id', $moduleIds)->where('estado', true)->whereHas('modulo', fn ($q) => $q->where('codigo', '!=', 'superadministracion'));
        $custom = $empleado?->usuario?->usuarioPermisos?->keyBy('permiso_id') ?? collect();
        $defaults = collect(config('employee_access.profiles'))->first(fn (array $profile): bool => ($profile['cargo'] ?? null) === $empleado?->cargo)['permissions'] ?? [];
        return $query->orderBy('modulo_id')->orderBy('nombre')->get()->groupBy(fn ($permission) => $permission->modulo->nombre)->map(fn ($items) => $items->map(fn ($permission) => ['id' => $permission->id, 'codigo' => $permission->codigo, 'nombre' => $permission->nombre, 'descripcion' => $permission->descripcion, 'modulo' => $permission->modulo->codigo, 'predeterminado' => in_array($permission->codigo, $defaults, true), 'personalizado' => $custom->has($permission->id), 'permitido' => $custom->has($permission->id) ? (bool) $custom[$permission->id]->permitido : in_array($permission->codigo, $defaults, true)])->values()->all())->all(); 
    }
}
