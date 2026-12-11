<?php

namespace App\Queries;

use App\Models\Empresa;
use App\Models\Modulo;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EmpresaQuery
{
    public function indicadores(): array
    {
        return ['total' => Empresa::count(), 'activas' => Empresa::where('estado', true)->count(), 'inactivas' => Empresa::where('estado', false)->count()];
    }
    public function listar(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return $this->base($filters)
            ->withCount(['usuarios', 'empresaModulos'])
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function papelera(int $perPage = 10): LengthAwarePaginator
    {
        return Empresa::onlyTrashed()->with(['usuarios' => fn ($q) => $q->withTrashed()])
            ->latest('deleted_at')->paginate($perPage)->withQueryString();
    }

    public function modulosAsignables(): Collection
    {
        return Modulo::query()->where('estado', true)
            ->whereNull('deleted_at')->where('codigo', '!=', 'superadministracion')
            ->orderBy('nombre')->get(['id', 'codigo', 'nombre', 'descripcion']);
    }

    public function base(array $filters): Builder
    {
        return Empresa::query()->when($filters['q'] ?? null, function (Builder $q, string $term): void {
            $like = '%'.trim($term).'%';
            $q->where(function (Builder $nested) use ($like): void {
                $nested->where('nombre', 'like', $like)->orWhere('razon_social', 'like', $like)
                    ->orWhere('rtn', 'like', $like)->orWhere('rubro', 'like', $like)
                    ->orWhere('departamento', 'like', $like)->orWhere('municipio', 'like', $like);
            });
        })->when(isset($filters['estado']) && $filters['estado'] !== '',
            fn (Builder $q) => $q->where('estado', (bool) $filters['estado']))
            ->when($filters['rubro'] ?? null, fn (Builder $q, string $rubro) => $q->where('rubro', $rubro));
    }
}
