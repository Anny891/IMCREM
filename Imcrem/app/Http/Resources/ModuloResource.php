<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ModuloResource extends JsonResource
{
    public function toArray(Request $request): array { return ['id' => $this->id, 'codigo' => $this->codigo, 'nombre' => $this->nombre, 'descripcion' => $this->descripcion, 'estado' => (bool) $this->estado, 'empresas_habilitadas' => $this->empresas_habilitadas_count ?? 0, 'permisos' => $this->whenLoaded('permisos', fn () => $this->permisos->map(fn ($permiso) => ['id' => $permiso->id, 'codigo' => $permiso->codigo, 'nombre' => $permiso->nombre, 'predeterminado_empleado' => (bool) $permiso->predeterminado_empleado]))]; }
}
