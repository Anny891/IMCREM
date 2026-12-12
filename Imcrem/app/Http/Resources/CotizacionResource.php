<?php
namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;
class CotizacionResource extends JsonResource
{
 public function toArray($request): array{return ['id'=>$this->id,'numero_cotizacion'=>$this->numero_cotizacion,'cliente_id'=>$this->cliente_id,'nombre_cliente'=>$this->nombre_cliente,'telefono_cliente'=>$this->telefono_cliente,'rtn_cliente'=>$this->rtn_cliente,'fecha'=>$this->fecha,'fecha_vencimiento'=>$this->fecha_vencimiento,'subtotal'=>(float)$this->subtotal,'descuento'=>(float)$this->descuento,'total'=>(float)$this->total,'estado'=>$this->display_state??$this->estado,'observaciones'=>$this->observaciones,'token_publico'=>$this->when($request->user(),$this->token_publico),'detalles'=>DetalleCotizacionResource::collection($this->whenLoaded('detalles'))];}
}
