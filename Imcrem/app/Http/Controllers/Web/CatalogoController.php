<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\{Bitacora,Empresa};
use App\Services\{CatalogoService,PermisoService,PublicLinkService};
use Illuminate\Http\{RedirectResponse,Request};
use Illuminate\View\View;

class CatalogoController extends Controller
{
    public function __construct(private readonly PermisoService $permissions, private readonly CatalogoService $catalogo) {}

    public function index(Request $request): View
    {
        $this->allow($request, 'gestion_comercial.configurar_catalogo_publico');
        $company = $request->attributes->get('current_company');
        $products = $this->catalogo->adminProducts($company, $request->only(['q', 'categoria', 'marca', 'disponibilidad', 'publicacion']));
        $all = $company->productos()->where('estado', true); $published = (clone $all)->where('visible_catalogo', true);
        return view('catalogo.index', ['empresa' => $company, 'productos' => $products, 'categorias' => $this->catalogo->categories($company), 'marcas' => $this->catalogo->brands($company), 'url' => app(PublicLinkService::class)->path('catalogo/'.$company->slug), 'stats' => ['total' => $all->count(), 'published' => (clone $published)->count(), 'hidden' => (clone $all)->where('visible_catalogo', false)->count(), 'soldout' => (clone $published)->where('stock_actual', '<=', 0)->count()]]);
    }

    public function visibility(Request $request, int $producto): RedirectResponse
    {
        $this->allow($request, 'gestion_comercial.configurar_catalogo_publico'); $company = $request->attributes->get('current_company');
        $product = $company->productos()->where('estado', true)->findOrFail($producto); $this->catalogo->setVisibility($product, $request->boolean('visible_catalogo'), $request->user());
        return back()->with('status', 'Visibilidad del producto actualizada.');
    }

    public function bulkVisibility(Request $request): RedirectResponse
    {
        $this->allow($request, 'gestion_comercial.configurar_catalogo_publico'); $data = $request->validate(['productos' => ['required', 'array'], 'productos.*' => ['integer'], 'visible_catalogo' => ['required', 'boolean']]);
        $this->catalogo->setVisibilityMany($request->attributes->get('current_company'), $data['productos'], $data['visible_catalogo'], $request->user());
        return back()->with('status', 'Visibilidad actualizada para los productos seleccionados.');
    }

    public function toggle(Request $request): RedirectResponse
    {
        $this->allow($request, 'gestion_comercial.configurar_catalogo_publico');
        $company = $request->attributes->get('current_company');
        $company->forceFill(['catalogo_activo' => $request->boolean('catalogo_activo')])->save();
        (new Bitacora)->forceFill(['empresa_id' => $company->id, 'user_id' => $request->user()->id, 'modulo' => 'gestion_comercial', 'accion' => $company->catalogo_activo ? 'activar_catalogo' : 'desactivar_catalogo', 'entidad' => 'Empresa', 'registro_id' => $company->id, 'descripcion' => $company->catalogo_activo ? 'Catálogo público activado.' : 'Catálogo público desactivado.'])->save();
        return back()->with('status', $company->catalogo_activo ? 'Catálogo público activado.' : 'Catálogo público desactivado.');
    }

    public function publicIndex(string $empresa, CatalogoService $service, Request $request): View
    {
        $company = $service->company($empresa);
        return view('catalogo.public', ['empresa' => $company, 'habilitado' => $service->enabled($company), 'productos' => $service->products($company, $request->only(['q', 'categoria', 'disponibilidad'])), 'categorias' => $service->categories($company), 'marcas' => $service->brands($company), 'marca' => null, 'whatsapp' => $service->whatsapp((string) $company->whatsapp)]);
    }

    public function publicBrand(string $empresa, string $marca, CatalogoService $service, Request $request): View
    {
        $company = $service->company($empresa);
        return view('catalogo.public', ['empresa' => $company, 'habilitado' => $service->enabled($company), 'productos' => $service->products($company, $request->only(['q', 'categoria', 'disponibilidad']), $marca), 'categorias' => $service->categories($company), 'marcas' => $service->brands($company), 'marca' => $marca, 'whatsapp' => $service->whatsapp((string) $company->whatsapp)]);
    }

    private function allow(Request $request, string $permission): void { abort_unless($this->permissions->tienePermiso($request->user(), $permission), 403); }
}
