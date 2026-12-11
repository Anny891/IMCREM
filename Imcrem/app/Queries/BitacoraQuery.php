<?php

namespace App\Queries;

use App\Models\Bitacora;
use App\Models\Empresa;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class BitacoraQuery
{
    public function listar(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return Bitacora::query()->with(['usuario', 'empresa'])->whereIn('modulo', ['empresas', 'usuarios', 'modulos', 'configuracion'])->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w->where('descripcion', 'like', "%{$term}%")->orWhere('accion', 'like', "%{$term}%")->orWhere('entidad', 'like', "%{$term}%")))->when($filters['user_id'] ?? null, fn ($q, $id) => $q->where('user_id', $id))->when($filters['modulo'] ?? null, fn ($q, $modulo) => $q->where('modulo', $modulo))->when($filters['accion'] ?? null, fn ($q, $accion) => $q->where('accion', $accion))->when($filters['empresa_id'] ?? null, fn ($q, $id) => $q->where('empresa_id', $id))->when($filters['desde'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))->when($filters['hasta'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date))->latest('created_at')->paginate($perPage)->withQueryString();
    }

    public function usuarios() { return User::query()->whereIn('rol', ['superadmin', 'admin'])->orderBy('name')->get(['id', 'name']); }
    public function empresas() { return Empresa::query()->orderBy('nombre')->get(['id', 'nombre']); }
}
