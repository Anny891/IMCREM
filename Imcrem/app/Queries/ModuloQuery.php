<?php

namespace App\Queries;

use App\Models\Modulo;

class ModuloQuery
{
    public function listar() { return Modulo::query()->withCount(['empresaModulos as empresas_habilitadas_count' => fn ($q) => $q->whereNull('deleted_at')->where('habilitado', true), 'permisos'])->with('permisos')->orderBy('nombre')->get(); }
    public function find(int $id): Modulo { return Modulo::with(['permisos', 'empresaModulos.empresa'])->withCount(['empresaModulos as empresas_habilitadas_count' => fn ($q) => $q->whereNull('deleted_at')->where('habilitado', true)])->findOrFail($id); }
}
