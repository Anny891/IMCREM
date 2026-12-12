<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cliente\StoreClienteRequest;
use App\Http\Resources\ClienteResource;
use App\Models\Cliente;
use App\Queries\ClienteQuery;
use App\Services\{ClienteService,PermisoService};
use Illuminate\Http\{JsonResponse,Request};
use LogicException;
class ClienteController extends Controller
{
    public function __construct(private readonly PermisoService $permissions) {}
    public function index(Request $r,ClienteQuery $q): JsonResponse { $this->allow($r,'gestion_comercial.consultar_clientes');return ClienteResource::collection($q->index($r->user(),$r->only(['q','clasificacion','estado'])))->response(); }
    public function store(StoreClienteRequest $r,ClienteService $s): JsonResponse { $this->allow($r,'gestion_comercial.registrar_clientes');return (new ClienteResource($s->save($r->validated(),$r->user())))->response()->setStatusCode(201); }
    public function show(Request $r,int $cliente): ClienteResource { $this->allow($r,'gestion_comercial.consultar_clientes');return new ClienteResource($this->client($r,$cliente)); }
    public function update(StoreClienteRequest $r,ClienteService $s,int $cliente): ClienteResource { $this->allow($r,'gestion_comercial.editar_clientes');return new ClienteResource($s->save($r->validated(),$r->user(),$this->client($r,$cliente))); }
    public function state(Request $r,ClienteService $s,int $cliente): ClienteResource { $this->allow($r,'gestion_comercial.editar_clientes');return new ClienteResource($s->state($this->client($r,$cliente),$r->boolean('estado'),$r->user())); }
    public function destroy(Request $r,ClienteService $s,int $cliente): JsonResponse { $this->allow($r,'gestion_comercial.eliminar_clientes');try{$s->delete($this->client($r,$cliente),$r->user());return response()->json(['message'=>'Cliente eliminado.']);}catch(LogicException $e){return response()->json(['message'=>$e->getMessage()],422);} }
    public function trash(Request $r,ClienteQuery $q): JsonResponse { $this->allow($r,'gestion_comercial.restaurar_clientes');return ClienteResource::collection($q->trash($r->user()))->response(); }
    public function restore(Request $r,ClienteService $s,int $id): ClienteResource { $this->allow($r,'gestion_comercial.restaurar_clientes');return new ClienteResource($s->restore($id,$r->user())); }
    private function client(Request $r,int $id): Cliente { return Cliente::where('empresa_id',$r->user()->empresa_id)->findOrFail($id); }
    private function allow(Request $r,string $permission): void { abort_unless($this->permissions->tienePermiso($r->user(),$permission),403); }
}
