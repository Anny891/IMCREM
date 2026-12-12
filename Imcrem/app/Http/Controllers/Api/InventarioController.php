<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventario\{AjusteInventarioRequest,AnularCompraRequest,StoreCategoriaRequest,StoreCompraRequest,StorePresentacionRequest,StoreProductoRequest,StoreProveedorRequest};
use App\Models\{Categoria,Compra,PresentacionProducto,Producto,Proveedor};
use App\Queries\InventarioQuery;
use App\Services\{InventarioService,PermisoService};
use Illuminate\Http\{JsonResponse,Request};
use LogicException;

class InventarioController extends Controller
{
    public function __construct(private readonly PermisoService $permissions) {}
    public function productos(Request $r,InventarioQuery $q): JsonResponse { $this->allow($r,'compras_inventario.consultar_productos_existencias'); $page=$q->productos($r->user(),$r->only(['q','categoria_id','estado','disponibilidad'])); if(!$this->permissions->tienePermiso($r->user(),'compras_inventario.consultar_costos_compra')){$page->getCollection()->each->makeHidden(['costo_promedio']);} return response()->json($page); }
    public function movimientos(Request $r,InventarioQuery $q): JsonResponse { $this->allow($r,'compras_inventario.consultar_movimientos_inventario'); $page=$q->movimientos($r->user(),$r->only(['producto_id','tipo_movimiento','desde','hasta'])); if(!$this->permissions->tienePermiso($r->user(),'compras_inventario.consultar_costos_compra')){$page->getCollection()->each->makeHidden(['costo_unitario']);} return response()->json($page); }
    public function producto(StoreProductoRequest $r,InventarioService $s): JsonResponse { $this->allow($r,'compras_inventario.registrar_productos'); return response()->json($s->producto($r->validated(),$r->user()),201); }
    public function productoUpdate(StoreProductoRequest $r,InventarioService $s,int $id): JsonResponse { $this->allow($r,'compras_inventario.editar_productos'); return response()->json($s->producto($r->validated(),$r->user(),$this->product($r,$id))); }
    public function productoState(Request $r,InventarioService $s,int $id): JsonResponse { $this->allow($r,'compras_inventario.editar_productos'); return response()->json($s->estado($this->product($r,$id),$r->boolean('estado'),$r->user())); }
    public function productoDelete(Request $r,InventarioService $s,int $id): JsonResponse { $this->allow($r,'compras_inventario.eliminar_productos'); try{$s->eliminar($this->product($r,$id),$r->user());return response()->json(['message'=>'Producto eliminado.']);}catch(LogicException $e){return response()->json(['message'=>$e->getMessage()],422);} }
    public function productoTrash(Request $r,InventarioQuery $q): JsonResponse { $this->allow($r,'compras_inventario.restaurar_productos'); return response()->json($q->productosTrash($r->user())); }
    public function productoRestore(Request $r,InventarioService $s,int $id): JsonResponse { $this->allow($r,'compras_inventario.restaurar_productos'); return response()->json($s->restaurar(Producto::class,$id,$r->user())); }
    public function categorias(Request $r,InventarioQuery $q): JsonResponse { $this->allow($r,'compras_inventario.gestionar_categorias'); return response()->json($q->categorias($r->user(),$r->only('q'))); }
    public function categoriaTrash(Request $r,InventarioQuery $q): JsonResponse { $this->allow($r,'compras_inventario.gestionar_categorias'); return response()->json($q->categoriasTrash($r->user())); }
    public function categoriaRestore(Request $r,InventarioService $s,int $id): JsonResponse { $this->allow($r,'compras_inventario.gestionar_categorias'); return response()->json($s->restaurar(Categoria::class,$id,$r->user())); }
    public function categoria(StoreCategoriaRequest $r,InventarioService $s): JsonResponse { $this->allow($r,'compras_inventario.gestionar_categorias'); return response()->json($s->categoria($r->validated(),$r->user()),201); }
    public function categoriaShow(Request $r,int $id): JsonResponse { $this->allow($r,'compras_inventario.gestionar_categorias'); return response()->json(Categoria::where('empresa_id',$r->user()->empresa_id)->findOrFail($id)); }
    public function categoriaUpdate(StoreCategoriaRequest $r,InventarioService $s,int $id): JsonResponse { $this->allow($r,'compras_inventario.gestionar_categorias'); return response()->json($s->categoria($r->validated(),$r->user(),Categoria::where('empresa_id',$r->user()->empresa_id)->findOrFail($id))); }
    public function categoriaState(Request $r,InventarioService $s,int $id): JsonResponse { $this->allow($r,'compras_inventario.gestionar_categorias'); return response()->json($s->estado(Categoria::where('empresa_id',$r->user()->empresa_id)->findOrFail($id),$r->boolean('estado'),$r->user())); }
    public function categoriaDelete(Request $r,InventarioService $s,int $id): JsonResponse { $this->allow($r,'compras_inventario.gestionar_categorias'); try{$s->eliminar(Categoria::where('empresa_id',$r->user()->empresa_id)->findOrFail($id),$r->user());return response()->json(['message'=>'Categoría eliminada.']);}catch(LogicException $e){return response()->json(['message'=>$e->getMessage()],422);} }
    public function proveedores(Request $r,InventarioQuery $q): JsonResponse { $this->allow($r,'compras_inventario.gestionar_proveedores'); return response()->json($q->proveedores($r->user(),$r->only('q'))); }
    public function proveedoresTrash(Request $r,InventarioQuery $q): JsonResponse { $this->allow($r,'compras_inventario.gestionar_proveedores'); return response()->json($q->proveedoresTrash($r->user())); }
    public function proveedorRestore(Request $r,InventarioService $s,int $id): JsonResponse { $this->allow($r,'compras_inventario.gestionar_proveedores'); return response()->json($s->restaurar(Proveedor::class,$id,$r->user())); }
    public function proveedor(StoreProveedorRequest $r,InventarioService $s): JsonResponse { $this->allow($r,'compras_inventario.gestionar_proveedores'); return response()->json($s->proveedor($r->validated(),$r->user()),201); }
    public function proveedorUpdate(StoreProveedorRequest $r,InventarioService $s,int $id): JsonResponse { $this->allow($r,'compras_inventario.gestionar_proveedores'); return response()->json($s->proveedor($r->validated(),$r->user(),Proveedor::where('empresa_id',$r->user()->empresa_id)->findOrFail($id))); }
    public function compras(Request $r,InventarioQuery $q): JsonResponse { $this->allow($r,'compras_inventario.consultar_compras'); return response()->json($q->compras($r->user(),$r->only('q'))); }
    public function compra(StoreCompraRequest $r,InventarioService $s): JsonResponse { $this->allow($r,'compras_inventario.registrar_compras'); try{return response()->json($s->compra($r->validated(),$r->user()),201);}catch(LogicException $e){return response()->json(['message'=>$e->getMessage()],422);} }
    public function anular(AnularCompraRequest $r,InventarioService $s,int $id): JsonResponse { $this->allow($r,'compras_inventario.anular_compras'); try{return response()->json($s->anular($this->purchase($r,$id),$r->string('motivo_anulacion')->toString(),$r->user()));}catch(LogicException $e){return response()->json(['message'=>$e->getMessage()],422);} }
    public function ajuste(AjusteInventarioRequest $r,InventarioService $s,int $id): JsonResponse { $this->allow($r,'compras_inventario.realizar_ajustes_inventario'); try{return response()->json($s->ajuste($this->product($r,$id),$r->validated(),$r->user()),201);}catch(LogicException $e){return response()->json(['message'=>$e->getMessage()],422);} }
    public function presentaciones(Request $r,InventarioQuery $q,int $id): JsonResponse { $this->allow($r,'compras_inventario.gestionar_presentaciones'); return response()->json($q->presentaciones($r->user(),$id)); }
    public function presentacionTrash(Request $r,InventarioQuery $q,int $id): JsonResponse { $this->allow($r,'compras_inventario.gestionar_presentaciones'); return response()->json($q->presentacionesTrash($r->user(),$id)); }
    public function presentacionStore(StorePresentacionRequest $r,InventarioService $s,int $id): JsonResponse { $this->allow($r,'compras_inventario.gestionar_presentaciones'); return response()->json($s->presentacion($r->validated(),$this->product($r,$id),$r->user()),201); }
    public function presentacionState(Request $r,InventarioService $s,int $id,int $presentation): JsonResponse { $this->allow($r,'compras_inventario.gestionar_presentaciones'); $product=$this->product($r,$id); return response()->json($s->estado($product->presentaciones()->findOrFail($presentation),$r->boolean('estado'),$r->user())); }
    public function presentacionDelete(Request $r,InventarioService $s,int $id,int $presentation): JsonResponse { $this->allow($r,'compras_inventario.gestionar_presentaciones'); try{$product=$this->product($r,$id);$s->eliminar($product->presentaciones()->findOrFail($presentation),$r->user());return response()->json(['message'=>'Presentación eliminada.']);}catch(LogicException $e){return response()->json(['message'=>$e->getMessage()],422);} }
    public function presentacionRestore(Request $r,InventarioService $s,int $id,int $presentation): JsonResponse { $this->allow($r,'compras_inventario.gestionar_presentaciones'); return response()->json($s->restaurarPresentacion($presentation,$this->product($r,$id),$r->user())); }
    private function product(Request $r,int $id): Producto { return Producto::where('empresa_id',$r->user()->empresa_id)->findOrFail($id); }
    private function purchase(Request $r,int $id): Compra { return Compra::where('empresa_id',$r->user()->empresa_id)->findOrFail($id); }
    private function allow(Request $r,string $permission): void { abort_unless($this->permissions->tienePermiso($r->user(),$permission),403); }
}
