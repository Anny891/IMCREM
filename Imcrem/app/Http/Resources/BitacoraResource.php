<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BitacoraResource extends JsonResource
{
    public function toArray(Request $request): array { return ['id' => $this->id, 'fecha' => $this->created_at?->toISOString(), 'usuario' => $this->usuario?->only(['id', 'name', 'username']), 'accion' => $this->accion, 'modulo' => $this->modulo, 'entidad' => $this->entidad, 'empresa' => $this->empresa?->only(['id', 'nombre']), 'descripcion' => $this->descripcion, 'datos_anteriores' => $this->safeData($this->datos_anteriores), 'datos_nuevos' => $this->safeData($this->datos_nuevos)]; }
    private function safeData(?array $data): array { $blocked = ['password', 'password_confirmation', 'token', 'hash', 'secret', 'cookie']; return collect($data ?? [])->except($blocked)->map(fn ($value) => is_scalar($value) || $value === null ? $value : (is_array($value) ? '[datos]' : '[oculto]'))->all(); }
}
