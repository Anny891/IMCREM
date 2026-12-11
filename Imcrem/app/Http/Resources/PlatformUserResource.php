<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlatformUserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'username' => $this->username, 'email' => $this->email, 'rol' => $this->rol, 'estado' => (bool) $this->estado, 'empresa' => $this->whenLoaded('empresa', fn () => $this->empresa?->only(['id', 'nombre'])), 'created_at' => $this->created_at?->toISOString()];
    }
}
