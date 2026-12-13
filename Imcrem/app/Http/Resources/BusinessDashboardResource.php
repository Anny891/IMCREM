<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BusinessDashboardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $cards = collect($this->resource['resumen']['cards'])
            ->filter(fn (array $card): bool => (bool) ($card['available'] ?? false))
            ->values()
            ->all();

        return ['empresa' => $this->resource['empresa']->only(['id', 'nombre', 'slug', 'logo']), 'usuario' => $this->resource['usuario']->only(['id', 'name', 'username', 'rol']), 'area' => $this->resource['area'], 'cards' => $cards, 'counts' => $this->resource['resumen']['counts']];
    }
}
