<?php

namespace App\Http\Resources;

use App\Services\PermisoService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DetalleCompraResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $canSeeCost = $request->user() && app(PermisoService::class)
            ->tienePermiso($request->user(), 'compras_inventario.consultar_costos_compra');

        return [
            'producto_id' => $this->producto_id,
            'nombre_producto' => $this->nombre_producto,
            'nombre_presentacion' => $this->nombre_presentacion,
            'cantidad' => (float) $this->cantidad,
            'cantidad_base' => (float) $this->cantidad_base,
            'costo_presentacion' => $this->when($canSeeCost, (float) $this->costo_presentacion),
            'costo_unitario' => $this->when($canSeeCost, (float) $this->costo_unitario),
            'subtotal' => $this->when($canSeeCost, (float) $this->subtotal),
        ];
    }
}
