<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmpleadoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $admin = $request->user()?->rol === 'admin';
        return ['id' => $this->id, 'dni' => $this->dni, 'nombre' => $this->nombre, 'telefono' => $this->telefono, 'email' => $this->email, 'direccion' => $this->direccion, 'cargo' => $this->cargo, 'fecha_contratacion' => $this->fecha_contratacion?->toDateString(), 'salario_base' => $admin ? $this->salario_base : null, 'frecuencia_pago' => $this->frecuencia_pago, 'estado' => (bool) $this->estado, 'empresa_id' => $this->empresa_id, 'tiene_cuenta' => $this->user_id !== null, 'cuenta' => $this->whenLoaded('usuario', fn () => $this->usuario?->only(['id', 'username', 'email', 'estado', 'rol']))];
    }
}
