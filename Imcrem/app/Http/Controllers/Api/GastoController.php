<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;use App\Models\Gasto;use App\Services\{GastoService,PermisoService};use Illuminate\Http\Request;
class GastoController extends Controller
{
 public function index(Request $r,PermisoService $p){$this->allow($r,$p,'gestion_financiera.consultar_gastos');return Gasto::where('empresa_id',$r->user()->empresa_id)->latest('fecha')->paginate(10);}
 public function store(Request $r,GastoService $s,PermisoService $p){$this->allow($r,$p,'gestion_financiera.registrar_gastos');$d=$r->validate(['concepto'=>'required|string|max:150','monto'=>'required|numeric|gt:0','fecha'=>'required|date','metodo_pago'=>'required|in:efectivo,transferencia,tarjeta']);return response()->json($s->crear($d,$r->user()),201);}
 public function show(Request $r,int $id,PermisoService $p){$this->allow($r,$p,'gestion_financiera.consultar_gastos');return Gasto::where('empresa_id',$r->user()->empresa_id)->findOrFail($id);}
 public function cancel(Request $r,int $id,GastoService $s,PermisoService $p){$this->allow($r,$p,'gestion_financiera.anular_gastos');$d=$r->validate(['motivo'=>'required|string|max:1000']);return $s->anular(Gasto::findOrFail($id),$d['motivo'],$r->user());}
 private function allow(Request $r,PermisoService $p,string $x):void{abort_unless($p->tienePermiso($r->user(),$x),403);}
}
