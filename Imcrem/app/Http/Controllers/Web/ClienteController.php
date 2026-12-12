<?php
namespace App\Http\Controllers\Web;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cliente\StoreClienteRequest;
use App\Models\Cliente;
use App\Http\Resources\ClienteResource;
use App\Queries\ClienteQuery;
use App\Services\{ClienteService,PermisoService};
use Illuminate\Http\{RedirectResponse,Request};
use Illuminate\View\View;
use LogicException;
class ClienteController extends Controller
{
    public function __construct(private readonly PermisoService $permissions) {}
    public function index(Request $r,ClienteQuery $q): View { $this->allow($r,'gestion_comercial.consultar_clientes');$u=$r->user();return view('clientes.index',['clientes'=>$q->index($u,$r->only(['q','clasificacion','estado'])),'indicadores'=>$q->indicators($u),'filters'=>$r->only(['q','clasificacion','estado']),'canDelete'=>$this->permissions->tienePermiso($u,'gestion_comercial.eliminar_clientes')]); }
    public function create(Request $r): View { $this->allow($r,'gestion_comercial.registrar_clientes');return view('clientes.create',['cliente'=>null]); }
    public function store(StoreClienteRequest $r,ClienteService $s): RedirectResponse|\Illuminate\Http\JsonResponse { $this->allow($r,'gestion_comercial.registrar_clientes');$client=$s->save($r->validated(),$r->user());if($r->expectsJson())return response()->json((new ClienteResource($client))->resolve(),201);return redirect()->route('clientes.index')->with('status','Cliente registrado.'); }
    public function show(Request $r,int $cliente): View { $this->allow($r,'gestion_comercial.consultar_clientes');$client=$this->client($r,$cliente);return view('clientes.show',['cliente'=>$client,'ventas'=>$client->ventas()->latest('id')->paginate(10)]); }
    public function edit(Request $r,int $cliente): View { $this->allow($r,'gestion_comercial.editar_clientes');return view('clientes.edit',['cliente'=>$this->client($r,$cliente)]); }
    public function update(StoreClienteRequest $r,ClienteService $s,int $cliente): RedirectResponse { $this->allow($r,'gestion_comercial.editar_clientes');$s->save($r->validated(),$r->user(),$this->client($r,$cliente));return redirect()->route('clientes.index')->with('status','Cliente actualizado.'); }
    public function state(Request $r,ClienteService $s,int $cliente): RedirectResponse { $this->allow($r,'gestion_comercial.editar_clientes');$client=$this->client($r,$cliente);$s->state($client,$r->boolean('estado'),$r->user());return back(); }
    public function destroy(Request $r,ClienteService $s,int $cliente): RedirectResponse { $this->allow($r,'gestion_comercial.eliminar_clientes');try{$s->delete($this->client($r,$cliente),$r->user());return back()->with('status','Cliente enviado a la papelera.');}catch(LogicException $e){return back()->withErrors(['form'=>$e->getMessage()]);} }
    public function trash(Request $r,ClienteQuery $q): View { $this->allow($r,'gestion_comercial.restaurar_clientes');return view('clientes.trash',['clientes'=>$q->trash($r->user())]); }
    public function restore(Request $r,ClienteService $s,int $id): RedirectResponse { $this->allow($r,'gestion_comercial.restaurar_clientes');$s->restore($id,$r->user());return back()->with('status','Cliente restaurado como inactivo.'); }
    private function client(Request $r,int $id): Cliente { return Cliente::where('empresa_id',$r->user()->empresa_id)->findOrFail($id); }
    private function allow(Request $r,string $permission): void { abort_unless($this->permissions->tienePermiso($r->user(),$permission),403); }
}
