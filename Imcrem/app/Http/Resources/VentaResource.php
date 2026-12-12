<?php
namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;
class VentaResource extends JsonResource
{
    public function toArray($request): array { return ['id'=>$this->id,'numero_venta'=>$this->numero_venta,'fecha'=>$this->fecha,'cliente_id'=>$this->cliente_id,'nombre_cliente'=>$this->nombre_cliente,'subtotal'=>(float)$this->subtotal,'descuento'=>(float)$this->descuento,'total'=>(float)$this->total,'metodo_pago'=>$this->metodo_pago,'cambio'=>$this->cambio===null?null:(float)$this->cambio,'estado'=>$this->estado,'detalles'=>DetalleVentaResource::collection($this->whenLoaded('detalles'))]; }
}
