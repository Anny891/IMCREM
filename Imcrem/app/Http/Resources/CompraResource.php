<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompraResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'numero_compra' => $this->numero_compra,
            'numero_factura' => $this->numero_factura,
            'fecha' => $this->fecha?->toISOString(),
            'proveedor' => $this->whenLoaded('proveedor', fn () => $this->proveedor?->only(['id', 'nombre_comercial', 'rtn'])),
            'metodo_pago' => $this->metodo_pago,
            'total' => (float) $this->total,
            'estado' => $this->estado,
            'observaciones' => $this->observaciones,
            'detalles' => DetalleCompraResource::collection($this->whenLoaded('detalles')),
        ];
    }
}
