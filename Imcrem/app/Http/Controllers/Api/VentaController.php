<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Http\Requests\Venta\{AnularVentaRequest,StoreVentaRequest};
use App\Http\Resources\VentaResource;
use App\Models\{Producto,Venta};
use App\Services\{PermisoService,VentaService};
use Illuminate\Http\{JsonResponse,Request};
use LogicException;
class VentaController extends Controller
{
    public function __construct(private readonly PermisoService $permissions) {}
    public function products(Request $r): JsonResponse { $this->allow($r,'ventas_caja_cotizaciones.consultar_ventas');$q=trim((string)$r->input('q'));$items=Producto::with(['categoria','presentaciones'=>fn($x)=>$x->where('estado',true)])->where('empresa_id',$r->user()->empresa_id)->where('estado',true)->when($q,fn($x)=>$x->where(fn($w)=>$w->where('nombre','like',"%$q%")->orWhere('codigo','like',"%$q%")->orWhere('codigo_barras','like',"%$q%")->orWhere('marca','like',"%$q%")))->latest('id')->paginate(15);return response()->json($items); }
    public function index(Request $r): JsonResponse { $this->allow($r,'ventas_caja_cotizaciones.consultar_ventas');$q=Venta::where('empresa_id',$r->user()->empresa_id)->when($r->input('q'),fn($x,$v)=>$x->where(fn($w)=>$w->where('numero_venta','like',"%$v%")->orWhere('nombre_cliente','like',"%$v%")))->when($r->input('metodo_pago'),fn($x,$v)=>$x->where('metodo_pago',$v))->when($r->input('estado'),fn($x,$v)=>$x->where('estado',$v))->latest('id')->paginate(10)->withQueryString();return VentaResource::collection($q)->response(); }
    public function store(StoreVentaRequest $r,VentaService $s): JsonResponse { $this->allow($r,'ventas_caja_cotizaciones.registrar_ventas');try{$u=$r->user();$discount=$this->permissions->tienePermiso($u,'ventas_caja_cotizaciones.aplicar_descuentos');$cost=$this->permissions->tienePermiso($u,'compras_inventario.consultar_costos_compra');return (new VentaResource($s->registrar($r->validated(),$u,$discount,$cost)))->response()->setStatusCode(201);}catch(LogicException $e){return response()->json(['message'=>$e->getMessage()],422);} }
    public function show(Request $r,int $venta): VentaResource { $this->allow($r,'ventas_caja_cotizaciones.consultar_ventas');return new VentaResource(Venta::where('empresa_id',$r->user()->empresa_id)->with('detalles')->findOrFail($venta)); }
    public function cancel(AnularVentaRequest $r,VentaService $s,int $venta): JsonResponse { $this->allow($r,'ventas_caja_cotizaciones.anular_ventas');try{$sale=Venta::where('empresa_id',$r->user()->empresa_id)->findOrFail($venta);$s->anular($sale,$r->validated()['motivo'],$r->user());return response()->json(['message'=>'Venta anulada.']);}catch(LogicException $e){return response()->json(['message'=>$e->getMessage()],422);} }
    private function allow(Request $r,string $p): void { abort_unless($this->permissions->tienePermiso($r->user(),$p),403); }
}
