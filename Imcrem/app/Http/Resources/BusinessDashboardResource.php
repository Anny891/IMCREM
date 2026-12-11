<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BusinessDashboardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['empresa' => $this->resource['empresa']->only(['id', 'nombre', 'slug', 'logo']), 'usuario' => $this->resource['usuario']->only(['id', 'name', 'username', 'rol']), 'area' => $this->resource['area'], 'cards' => $this->resource['resumen']['cards'], 'counts' => $this->resource['resumen']['counts']];
    }
}
