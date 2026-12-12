<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\{CatalogoService,PermisoService};
use App\Models\Producto;
use Illuminate\Http\{JsonResponse,Request};

class CatalogoController extends Controller
{
    public function __construct(private readonly CatalogoService $catalogo, private readonly PermisoService $permissions) {}

    public function publicIndex(string $empresa, Request $request): JsonResponse
    {
        $company = $this->catalogo->company($empresa);
        abort_unless($this->catalogo->enabled($company), 404, 'El catálogo no está disponible.');
        $products = $this->catalogo->products($company, $request->only(['q', 'categoria', 'disponibilidad']));
        $products->getCollection()->transform(fn ($product) => ['id' => $product->id, 'nombre' => $product->nombre, 'marca' => $product->marca, 'descripcion' => $product->descripcion, 'imagen' => $product->imagen, 'precio_venta' => $product->precio_venta, 'stock_actual' => $product->stock_actual, 'unidad_medida' => $product->unidad_medida, 'presentaciones' => $product->presentaciones->map(fn ($presentation) => ['id' => $presentation->id, 'nombre' => $presentation->nombre, 'equivalencia' => $presentation->unidades_equivalentes, 'precio' => $presentation->precio_venta])]);
        return response()->json(['empresa' => ['nombre' => $company->nombre, 'slug' => $company->slug, 'logo' => $company->logo], 'productos' => $products]);
    }

    public function validateSelection(string $empresa, Request $request): JsonResponse
    {
        $company = $this->catalogo->company($empresa);
        abort_unless($this->catalogo->enabled($company), 404, 'El catálogo no está disponible.');
        $data = $request->validate(['items' => ['required', 'array', 'max:50'], 'items.*.producto_id' => ['required', 'integer'], 'items.*.presentacion_id' => ['nullable', 'integer'], 'items.*.cantidad' => ['required', 'numeric', 'gt:0', 'max:999999']]);
        $result = $this->catalogo->selection($company, $data['items']);
        return response()->json(['total' => $result['total'], 'items' => collect($result['items'])->map(fn ($item) => ['producto_id' => $item['producto']->id, 'nombre' => $item['producto']->nombre, 'presentacion' => $item['presentacion']?->nombre ?: $item['producto']->unidad_medida, 'cantidad' => $item['cantidad'], 'precio' => $item['precio'], 'subtotal' => $item['subtotal']])]);
    }

    public function settings(Request $request): JsonResponse
    {
        $this->allow($request); $company = $request->attributes->get('current_company');
        return response()->json(['catalogo_activo' => (bool) $company->catalogo_activo, 'url' => app(\App\Services\PublicLinkService::class)->path('catalogo/'.$company->slug)]);
    }

    public function toggle(Request $request): JsonResponse
    {
        $this->allow($request); $data = $request->validate(['catalogo_activo' => ['required', 'boolean']]); $company = $request->attributes->get('current_company');
        $company->forceFill(['catalogo_activo' => $data['catalogo_activo']])->save();
        return response()->json(['catalogo_activo' => (bool) $company->catalogo_activo]);
    }

    public function visibility(Request $request, int $producto): JsonResponse
    {
        $this->allow($request); $data = $request->validate(['visible_catalogo' => ['required', 'boolean']]); $product = Producto::where('empresa_id', $request->user()->empresa_id)->where('estado', true)->findOrFail($producto);
        $updated = $this->catalogo->setVisibility($product, $data['visible_catalogo'], $request->user());
        return response()->json(['producto' => ['id' => $updated->id, 'nombre' => $updated->nombre, 'visible_catalogo' => (bool) $updated->visible_catalogo]]);
    }

    public function bulkVisibility(Request $request): JsonResponse
    {
        $this->allow($request); $data = $request->validate(['productos' => ['required', 'array'], 'productos.*' => ['integer'], 'visible_catalogo' => ['required', 'boolean']]);
        return response()->json(['actualizados' => $this->catalogo->setVisibilityMany($request->user()->empresa, $data['productos'], $data['visible_catalogo'], $request->user())]);
    }

    private function allow(Request $request): void { abort_unless($this->permissions->tienePermiso($request->user(), 'gestion_comercial.configurar_catalogo_publico'), 403); }
}
