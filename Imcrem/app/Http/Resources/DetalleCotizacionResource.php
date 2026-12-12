<?php
namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;
class DetalleCotizacionResource extends JsonResource
{
 public function toArray($request): array{return ['producto_id'=>$this->producto_id,'presentacion_id'=>$this->presentacion_id,'nombre_producto'=>$this->nombre_producto,'nombre_presentacion'=>$this->nombre_presentacion,'cantidad'=>(float)$this->cantidad,'unidades_equivalentes'=>(float)$this->unidades_equivalentes,'cantidad_base'=>(float)$this->cantidad_base,'precio_unitario'=>(float)$this->precio_unitario,'descuento'=>(float)$this->descuento,'subtotal'=>(float)$this->subtotal];}
}
