<?php

namespace App\Queries;

use App\Models\{Categoria,Producto,Proveedor,Compra,MovimientoInventario,PresentacionProducto,User};
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class InventarioQuery
{
    public function productos(User $user, array $filters = []): LengthAwarePaginator
    {
        return Producto::with('categoria')->where('empresa_id', $user->empresa_id)
            ->when($filters['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('nombre','like',"%$v%")->orWhere('codigo','like',"%$v%")->orWhere('codigo_barras','like',"%$v%")->orWhere('marca','like',"%$v%")))
            ->when(isset($filters['categoria_id']) && $filters['categoria_id'] !== '', fn ($q) => $q->where('categoria_id',$filters['categoria_id']))
            ->when(isset($filters['estado']) && $filters['estado'] !== '', fn ($q) => $q->where('estado',(bool) $filters['estado']))
            ->when(($filters['disponibilidad'] ?? '') === 'bajo', fn ($q) => $q->whereColumn('stock_actual','<=','stock_minimo')->where('stock_actual','>',0))
            ->when(($filters['disponibilidad'] ?? '') === 'agotado', fn ($q) => $q->where('stock_actual',0))
            ->latest('id')->paginate(10)->withQueryString();
    }

    public function categorias(User $user, array $filters = []): LengthAwarePaginator
    {
        return Categoria::where('empresa_id',$user->empresa_id)->when($filters['q'] ?? null, fn ($q,$v) => $q->where('nombre','like',"%$v%"))->latest('id')->paginate(10)->withQueryString();
    }
    public function categoriasTrash(User $user): LengthAwarePaginator
    { return Categoria::onlyTrashed()->where('empresa_id',$user->empresa_id)->latest('deleted_at')->paginate(10)->withQueryString(); }
    public function productosTrash(User $user): LengthAwarePaginator
    { return Producto::onlyTrashed()->where('empresa_id',$user->empresa_id)->latest('deleted_at')->paginate(10)->withQueryString(); }

    public function proveedores(User $user, array $filters = []): LengthAwarePaginator
    {
        return Proveedor::where('empresa_id',$user->empresa_id)
            ->when($filters['q'] ?? null, fn ($q,$v) => $q->where(fn ($w) => $w->where('nombre_comercial','like',"%$v%")->orWhere('rtn','like',"%$v%")))
            ->when(isset($filters['estado']) && $filters['estado'] !== '', fn ($q) => $q->where('estado',(bool)$filters['estado']))
            ->latest('id')->paginate(10)->withQueryString();
    }
    public function proveedoresTrash(User $user): LengthAwarePaginator
    { return Proveedor::onlyTrashed()->where('empresa_id',$user->empresa_id)->latest('deleted_at')->paginate(10)->withQueryString(); }

    public function compras(User $user, array $filters = []): LengthAwarePaginator
    {
        return Compra::with('proveedor')->where('empresa_id',$user->empresa_id)
            ->when($filters['q'] ?? null, fn ($q,$v) => $q->where(fn ($w) => $w
                ->where('numero_compra','like',"%$v%")
                ->orWhere('numero_factura','like',"%$v%")))
            ->when($filters['estado'] ?? null, fn ($q,$v) => $q->where('estado',$v))
            ->when($filters['desde'] ?? null, fn ($q,$v) => $q->whereDate('fecha','>=',$v))
            ->when($filters['hasta'] ?? null, fn ($q,$v) => $q->whereDate('fecha','<=',$v))
            ->latest('id')->paginate(10)->withQueryString();
    }

    public function presentaciones(User $user, int $productId): \Illuminate\Support\Collection
    {
        return PresentacionProducto::whereHas('producto', fn ($q) => $q->where('empresa_id',$user->empresa_id))->where('producto_id',$productId)->orderBy('nombre')->get();
    }
    public function presentacionesTrash(User $user, int $productId): \Illuminate\Support\Collection
    { return PresentacionProducto::onlyTrashed()->where('producto_id',$productId)->whereHas('producto', fn ($q) => $q->where('empresa_id',$user->empresa_id))->latest('deleted_at')->get(); }

    public function indicadores(User $user): array
    { $base=Producto::where('empresa_id',$user->empresa_id)->where('estado',true); return ['productos'=>$base->count(),'disponibles'=>(clone $base)->where('stock_actual','>','stock_minimo')->count(),'bajo'=>(clone $base)->where('stock_actual','>',0)->whereColumn('stock_actual','<=','stock_minimo')->count(),'agotados'=>(clone $base)->where('stock_actual',0)->count()]; }
    public function proveedoresIndicadores(User $user): array
    { $base=Proveedor::where('empresa_id',$user->empresa_id); return ['total'=>$base->count(),'activos'=>(clone $base)->where('estado',true)->count(),'inactivos'=>(clone $base)->where('estado',false)->count()]; }
    public function movimientos(User $user, array $filters = []): LengthAwarePaginator
    { return MovimientoInventario::with('producto','usuario')->where('empresa_id',$user->empresa_id)->when($filters['producto_id'] ?? null,fn($q,$v)=>$q->where('producto_id',$v))->when($filters['tipo_movimiento'] ?? null,fn($q,$v)=>$q->where('tipo_movimiento',$v))->when($filters['desde'] ?? null,fn($q,$v)=>$q->whereDate('created_at','>=',$v))->when($filters['hasta'] ?? null,fn($q,$v)=>$q->whereDate('created_at','<=',$v))->latest('id')->paginate(10)->withQueryString(); }
}
