<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cotizacion\StoreCotizacionRequest;
use App\Http\Resources\CotizacionResource;
use App\Models\Cotizacion;
use App\Services\{CotizacionService,PermisoService,VentaService};
use Illuminate\Http\{JsonResponse,Request};
use LogicException;
class CotizacionController extends Controller
{
 public function __construct(private readonly PermisoService $permissions){}
 public function index(Request $r): JsonResponse {$this->allow($r,'ventas_caja_cotizaciones.consultar_cotizaciones');$f=$r->validate(['q'=>'nullable|string|max:100','estado'=>'nullable|string|max:30','desde'=>'nullable|date','hasta'=>'nullable|date|after_or_equal:desde']);$q=Cotizacion::where('empresa_id',$r->user()->empresa_id)->when($f['q']??null,fn($x,$v)=>$x->where(fn($w)=>$w->where('numero_cotizacion','like',"%$v%")->orWhere('nombre_cliente','like',"%$v%")))->when($f['estado']??null,fn($x,$v)=>$x->where('estado',$v))->when($f['desde']??null,fn($x,$v)=>$x->whereDate('fecha','>=',$v))->when($f['hasta']??null,fn($x,$v)=>$x->whereDate('fecha','<=',$v))->latest('fecha')->paginate(10)->withQueryString();return CotizacionResource::collection($q)->response();}
 public function store(StoreCotizacionRequest $r,CotizacionService $s): JsonResponse {$this->allow($r,'ventas_caja_cotizaciones.crear_cotizaciones');$this->discountPermission($r);try{return (new CotizacionResource($s->save($r->validated(),$r->user())))->response()->setStatusCode(201);}catch(LogicException $e){return response()->json(['message'=>$e->getMessage()],422);}}
 public function show(Request $r,int $id): CotizacionResource {$this->allow($r,'ventas_caja_cotizaciones.consultar_cotizaciones');return new CotizacionResource(Cotizacion::where('empresa_id',$r->user()->empresa_id)->with('detalles')->findOrFail($id));}
 public function update(StoreCotizacionRequest $r,CotizacionService $s,int $id): CotizacionResource {$this->allow($r,'ventas_caja_cotizaciones.editar_cotizaciones');$this->discountPermission($r);$q=Cotizacion::where('empresa_id',$r->user()->empresa_id)->findOrFail($id);abort_unless($q->estado==='pendiente'&&\Illuminate\Support\Carbon::now('America/Tegucigalpa')->toDateString()<=$q->fecha_vencimiento->toDateString(),422);return new CotizacionResource($s->save($r->validated(),$r->user(),$q));}
 public function cancel(Request $r,CotizacionService $s,int $id): JsonResponse {$this->allow($r,'ventas_caja_cotizaciones.cancelar_cotizaciones');try{$s->cancel(Cotizacion::where('empresa_id',$r->user()->empresa_id)->findOrFail($id),$r->user());return response()->json(['message'=>'Cotización cancelada.']);}catch(LogicException $e){return response()->json(['message'=>$e->getMessage()],422);}}
 public function convert(Request $r,VentaService $sales,int $id): JsonResponse {$this->allow($r,'ventas_caja_cotizaciones.convertir_cotizaciones_ventas');try{$q=Cotizacion::where('empresa_id',$r->user()->empresa_id)->with('detalles')->findOrFail($id);$sale=$sales->registrarCotizacion($q,$r->validate(['metodo_pago'=>'required|in:efectivo,transferencia,tarjeta','efectivo_recibido'=>'nullable|numeric|min:0']),$r->user(),$this->permissions->tienePermiso($r->user(),'ventas_caja_cotizaciones.aplicar_descuentos'),$this->permissions->tienePermiso($r->user(),'compras_inventario.consultar_costos_compra'));return response()->json(['venta_id'=>$sale->id,'message'=>'Cotización convertida.'],201);}catch(LogicException $e){return response()->json(['message'=>$e->getMessage()],422);}}
 private function allow(Request $r,string $p): void{abort_unless($this->permissions->tienePermiso($r->user(),$p),403);}
 private function discountPermission(Request $r): void{if(!$this->permissions->tienePermiso($r->user(),'ventas_caja_cotizaciones.aplicar_descuentos')&&((float)$r->input('descuento_valor',0)>0||collect($r->input('detalles',[]))->contains(fn($d)=>(float)($d['descuento_valor']??0)>0)))abort(403);}
}
