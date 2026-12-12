<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;use App\Models\Nomina;use App\Services\{NominaService,PermisoService};use Illuminate\Http\Request;use LogicException;
class NominaController extends Controller
{
 public function index(Request $r,PermisoService $p){$this->allow($r,$p,'administracion_nominas.consultar_nominas');return Nomina::where('empresa_id',$r->user()->empresa_id)->latest()->paginate(10);}
 public function store(Request $r,NominaService $s,PermisoService $p){$this->allow($r,$p,'administracion_nominas.procesar_nominas');$d=$r->validate(['frecuencia_pago'=>'required|in:semanal,quincenal,mensual','periodo_inicio'=>'required|date','periodo_fin'=>'required|date','empleados'=>'required|array','empleados.*'=>'integer']);try{return response()->json($s->generar($d,$r->user()),201);}catch(LogicException $e){return response()->json(['message'=>$e->getMessage()],422);}}
 public function show(Request $r,int $id,PermisoService $p){$this->allow($r,$p,'administracion_nominas.consultar_nominas');return Nomina::where('empresa_id',$r->user()->empresa_id)->with('detalles.empleado')->findOrFail($id);}
 public function update(Request $r,int $id,NominaService $s,PermisoService $p){$this->allow($r,$p,'administracion_nominas.procesar_nominas');$d=$r->validate(['detalles'=>'required|array']);try{return $s->ajustar(Nomina::findOrFail($id),$d['detalles'],$r->user());}catch(LogicException $e){return response()->json(['message'=>$e->getMessage()],422);}}
 public function pay(Request $r,int $id,NominaService $s,PermisoService $p){$this->allow($r,$p,'administracion_nominas.pagar_nominas');$d=$r->validate(['fecha_pago'=>'required|date','metodo_pago'=>'required|in:efectivo,transferencia,tarjeta']);try{return $s->pagar(Nomina::findOrFail($id),$d,$r->user());}catch(LogicException $e){return response()->json(['message'=>$e->getMessage()],422);}}
 public function cancel(Request $r,int $id,NominaService $s,PermisoService $p){$this->allow($r,$p,'administracion_nominas.anular_nominas');$d=$r->validate(['motivo'=>'required|string|max:1000']);try{return $s->anular(Nomina::findOrFail($id),$d['motivo'],$r->user());}catch(LogicException $e){return response()->json(['message'=>$e->getMessage()],422);}}
 private function allow(Request $r,PermisoService $p,string $x):void{abort_unless($p->tienePermiso($r->user(),$x),403);}
}
