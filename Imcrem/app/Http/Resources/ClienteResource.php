<?php
namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;
class ClienteResource extends JsonResource
{
    public function toArray($request): array { return ['id'=>$this->id,'nombre'=>$this->nombre,'dni'=>$this->dni,'rtn'=>$this->rtn,'telefono'=>$this->telefono?:null,'email'=>$this->email,'direccion'=>$this->direccion,'clasificacion'=>$this->clasificacion,'estado'=>(bool)$this->estado,'empresa_id'=>$this->empresa_id,'created_at'=>$this->created_at?->toISOString()]; }
}
