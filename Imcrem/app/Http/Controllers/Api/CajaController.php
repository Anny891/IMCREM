<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Caja;
use App\Services\{CajaService,PermisoService};
use Illuminate\Http\{JsonResponse,Request};
use LogicException;
class CajaController extends Controller
{
 public function __construct(private readonly PermisoService $permissions){}
 public function show(Request $r,CajaService $s): JsonResponse {$this->allow($r,'ventas_caja_cotizaciones.consultar_caja');try{$c=$s->open($r->user());return response()->json(['caja'=>$c,'efectivo_esperado'=>$s->expected($c)]);}catch(LogicException $e){return response()->json(['caja'=>null,'message'=>$e->getMessage()]);}}
 public function open(Request $r,CajaService $s): JsonResponse {$this->allow($r,'ventas_caja_cotizaciones.abrir_caja');$d=$r->validate(['efectivo_inicial'=>'required|numeric|min:0']);try{return response()->json($s->abrir($r->user(),(float)$d['efectivo_inicial']),201);}catch(LogicException $e){return response()->json(['message'=>$e->getMessage()],422);}}
 public function movement(Request $r,CajaService $s): JsonResponse {$this->allow($r,'ventas_caja_cotizaciones.registrar_movimientos_caja');try{$m=$s->movimiento($r->user(),$r->input('tipo'),trim((string)$r->input('concepto')),(float)$r->input('monto'));return response()->json($m,201);}catch(LogicException $e){return response()->json(['message'=>$e->getMessage()],422);}}
 public function close(Request $r,CajaService $s): JsonResponse {$this->allow($r,'ventas_caja_cotizaciones.cerrar_caja');$d=$r->validate(['efectivo_contado'=>'required|numeric|min:0','observaciones'=>'nullable|string|max:1000']);try{return response()->json($s->cerrar($r->user(),(float)$d['efectivo_contado'],$d['observaciones']??null));}catch(LogicException $e){return response()->json(['message'=>$e->getMessage()],422);}}
 public function history(Request $r): JsonResponse {$this->allow($r,'ventas_caja_cotizaciones.consultar_caja');$q=Caja::where('empresa_id',$r->user()->empresa_id)->with(['usuarioApertura','usuarioCierre'])->when($r->estado,fn($x,$v)=>$x->where('estado',$v))->when($r->desde,fn($x,$v)=>$x->whereDate('fecha_apertura','>=',$v))->when($r->hasta,fn($x,$v)=>$x->whereDate('fecha_apertura','<=',$v))->latest('id');return response()->json($q->paginate(10)->withQueryString());}
 public function detail(Request $r,int $caja): JsonResponse {$this->allow($r,'ventas_caja_cotizaciones.consultar_caja');$box=Caja::where('empresa_id',$r->user()->empresa_id)->with(['usuarioApertura','usuarioCierre'])->findOrFail($caja);$movements=$box->movimientos()->with('usuario')->latest('id')->paginate(10)->withQueryString();return response()->json(['caja'=>$box,'efectivo_esperado'=>$box->estado==='abierta'?app(CajaService::class)->expected($box):$box->efectivo_esperado,'movimientos'=>$movements]);}
 private function allow(Request $r,string $p):void{abort_unless($this->permissions->tienePermiso($r->user(),$p),403);}
}
