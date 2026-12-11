<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmpresaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'nombre' => $this->nombre, 'razon_social' => $this->razon_social,
            'rtn' => $this->rtn, 'rubro' => $this->rubro, 'departamento' => $this->departamento,
            'municipio' => $this->municipio, 'direccion' => $this->direccion, 'telefono' => $this->telefono,
            'whatsapp' => $this->whatsapp, 'email' => $this->email, 'logo' => $this->logo,
            'slug' => $this->slug, 'estado' => (bool) $this->estado,
            'catalogo_activo' => (bool) $this->catalogo_activo, 'control_caja' => (bool) $this->control_caja,
            'created_at' => $this->created_at?->toISOString(), 'updated_at' => $this->updated_at?->toISOString(),
            'administrador' => $this->whenLoaded('usuarios', fn () => $this->usuarios->firstWhere('rol', 'admin')?->only(['id', 'name', 'username', 'email'])),
            'modulos' => $this->whenLoaded('modulos', fn () => $this->modulos->map(fn ($m) => ['id' => $m->id, 'codigo' => $m->codigo, 'nombre' => $m->nombre])),
        ];
    }
}
