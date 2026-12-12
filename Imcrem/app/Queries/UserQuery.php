<?php

namespace App\Queries;

use App\Models\Empresa;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserQuery
{
    public function listar(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return User::query()->with('empresa')->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('username', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")))->when($filters['empresa_id'] ?? null, fn ($q, $id) => $q->where('empresa_id', $id))->when($filters['rol'] ?? null, fn ($q, $rol) => $q->where('rol', $rol))->when(isset($filters['estado']) && $filters['estado'] !== '', fn ($q) => $q->where('estado', (bool) $filters['estado']))->where('rol', 'admin')->latest('id')->paginate($perPage)->withQueryString();
    }

    public function papelera(int $perPage = 10): LengthAwarePaginator { return User::onlyTrashed()->with('empresa')->where('rol', 'admin')->latest('deleted_at')->paginate($perPage)->withQueryString(); }
    public function empresasActivas() { return Empresa::query()->where('estado', true)->orderBy('nombre')->get(['id', 'nombre']); }
    public function indicadores(): array { return ['total' => User::where('rol', 'admin')->count(), 'activos' => User::where('rol', 'admin')->where('estado', true)->count(), 'inactivos' => User::where('rol', 'admin')->where('estado', false)->count(), 'admins' => User::where('rol', 'admin')->count(), 'empleados' => User::where('rol', 'empleado')->count()]; }
}
