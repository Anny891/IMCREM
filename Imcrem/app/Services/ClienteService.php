<?php
namespace App\Services;
use App\Models\{Bitacora,Cliente,User};
use Illuminate\Support\Facades\DB;
use LogicException;
class ClienteService
{
    public function save(array $data,User $actor,?Cliente $client=null): Cliente { return DB::transaction(function()use($data,$actor,$client){$client??=new Cliente;$client->forceFill(['empresa_id'=>$actor->empresa_id,'nombre'=>trim($data['nombre']),'dni'=>$data['dni']??null,'rtn'=>$data['rtn']??null,'telefono'=>$this->phone($data['telefono']??null),'email'=>$data['email']??null,'direccion'=>$data['direccion']??null,'clasificacion'=>$data['clasificacion']??'regular','estado'=>$data['estado']??true]);$client->save();$this->audit($actor,$client,$client->wasRecentlyCreated?'crear':'actualizar','Cliente guardado.');return $client;}); }
    public function state(Cliente $client,bool $state,User $actor): Cliente { $this->scope($client,$actor);$client->forceFill(['estado'=>$state])->save();$this->audit($actor,$client,$state?'activar':'desactivar',$state?'Cliente activado.':'Cliente desactivado.');return $client; }
    public function delete(Cliente $client,User $actor): void { $this->scope($client,$actor);$client->delete();$this->audit($actor,$client,'eliminar','Cliente enviado a la papelera.'); }
    public function restore(int $id,User $actor): Cliente { $client=Cliente::onlyTrashed()->where('empresa_id',$actor->empresa_id)->findOrFail($id);$client->restore();$client->forceFill(['estado'=>false])->save();$this->audit($actor,$client,'restaurar','Cliente restaurado como inactivo.');return $client; }
    private function scope(Cliente $client,User $actor): void { if((int)$client->empresa_id!==(int)$actor->empresa_id)abort(404); }
    private function phone(?string $value): string { $digits=preg_replace('/\D+/','',(string)$value);return str_starts_with($digits,'504')&&strlen($digits)===11?substr($digits,3):$digits; }
    private function audit(User $actor,Cliente $client,string $action,string $description): void { (new Bitacora)->forceFill(['empresa_id'=>$actor->empresa_id,'user_id'=>$actor->id,'modulo'=>'gestion_comercial','accion'=>$action,'entidad'=>'Cliente','registro_id'=>$client->id,'descripcion'=>$description])->save(); }
}
