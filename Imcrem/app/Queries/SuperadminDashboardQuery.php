<?php

namespace App\Queries;

use App\Models\Empresa;
use App\Models\Modulo;
use App\Models\User;
use Illuminate\Support\Collection;

class SuperadminDashboardQuery
{
    public function indicadores(): array
    {
        return [
            'empresas_total' => Empresa::query()->count(),
            'empresas_activas' => Empresa::query()->where('estado', true)->count(),
            'empresas_inactivas' => Empresa::query()->where('estado', false)->count(),
            'usuarios_total' => User::query()->count(),
            'modulos_activos' => Modulo::query()->where('estado', true)->count(),
        ];
    }

    public function empresasRecientes(int $limit = 5): Collection
    {
        return Empresa::query()
            ->select(['id', 'nombre', 'rubro', 'municipio', 'estado', 'created_at'])
            ->latest('created_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }
}
