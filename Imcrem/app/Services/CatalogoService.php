<?php

namespace App\Services;

use App\Models\{Bitacora,Empresa,EmpresaModulo,Producto,User};
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CatalogoService
{
    public function company(string $slug): Empresa
    {
        return Empresa::query()->where('slug', $slug)->where('estado', true)->firstOrFail();
    }

    public function enabled(Empresa $company): bool
    {
        return (bool) $company->catalogo_activo && EmpresaModulo::query()
            ->where('empresa_id', $company->id)->where('habilitado', true)->whereHas('modulo', fn ($q) => $q->where('codigo', 'gestion_comercial')->where('estado', true))->exists();
    }

    public function products(Empresa $company, array $filters = [], ?string $brand = null)
    {
        return Producto::query()->with(['categoria', 'presentaciones' => fn ($q) => $q->where('estado', true)->orderBy('nombre')])
            ->where('empresa_id', $company->id)->where('estado', true)->where('visible_catalogo', true)
            ->when($brand, fn ($q) => $q->where('marca_slug', Str::slug($brand)))
            ->when($filters['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('nombre', 'like', "%{$v}%")->orWhere('marca', 'like', "%{$v}%")))
            ->when($filters['categoria'] ?? null, fn ($q, $v) => $q->where('categoria_id', $v))
            ->when(($filters['disponibilidad'] ?? null) === 'disponible', fn ($q) => $q->where('stock_actual', '>', 0))
            ->when(($filters['disponibilidad'] ?? null) === 'agotado', fn ($q) => $q->where('stock_actual', '<=', 0))
            ->orderBy('nombre')->paginate(12)->withQueryString();
    }

    public function adminProducts(Empresa $company, array $filters = [])
    {
        return Producto::query()->with('categoria')->where('empresa_id', $company->id)->where('estado', true)
            ->when($filters['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('nombre', 'like', "%{$v}%")->orWhere('marca', 'like', "%{$v}%")->orWhere('codigo', 'like', "%{$v}%")))
            ->when($filters['categoria'] ?? null, fn ($q, $v) => $q->where('categoria_id', $v))
            ->when($filters['marca'] ?? null, fn ($q, $v) => $q->where('marca_slug', $v))
            ->when(($filters['disponibilidad'] ?? null) === 'disponible', fn ($q) => $q->where('stock_actual', '>', 0))
            ->when(($filters['disponibilidad'] ?? null) === 'agotado', fn ($q) => $q->where('stock_actual', '<=', 0))
            ->when(isset($filters['publicacion']) && $filters['publicacion'] !== '', fn ($q) => $q->where('visible_catalogo', (bool) $filters['publicacion']))
            ->orderBy('nombre')->paginate(10)->withQueryString();
    }

    public function setVisibility(Producto $product, bool $visible, User $actor): Producto
    {
        $product->forceFill(['visible_catalogo' => $visible])->save();
        (new Bitacora)->forceFill(['empresa_id' => $actor->empresa_id, 'user_id' => $actor->id, 'modulo' => 'gestion_comercial', 'accion' => $visible ? 'publicar_producto' : 'ocultar_producto', 'entidad' => 'Producto', 'registro_id' => $product->id, 'descripcion' => $visible ? 'Producto publicado en el catálogo.' : 'Producto ocultado del catálogo.'])->save();
        return $product->fresh();
    }

    public function setVisibilityMany(Empresa $company, array $ids, bool $visible, User $actor): int
    {
        $count = 0;
        foreach (Producto::where('empresa_id', $company->id)->whereIn('id', $ids)->where('estado', true)->get() as $product) { $this->setVisibility($product, $visible, $actor); $count++; }
        return $count;
    }

    public function categories(Empresa $company): Collection
    {
        return $company->categorias()->where('estado', true)->whereHas('productos', fn ($q) => $q->where('estado', true)->where('visible_catalogo', true))->orderBy('nombre')->get(['id', 'nombre']);
    }

    public function brands(Empresa $company): Collection
    {
        return $company->productos()->where('estado', true)->where('visible_catalogo', true)->whereNotNull('marca')->where('marca', '<>', '')->select('marca', 'marca_slug')->distinct()->orderBy('marca')->get();
    }

    public function selection(Empresa $company, array $lines): array
    {
        $totals = [];
        $items = [];
        foreach ($lines as $line) {
            $product = Producto::query()->where('empresa_id', $company->id)->where('estado', true)->where('visible_catalogo', true)->find($line['producto_id'] ?? 0);
            if (! $product) throw ValidationException::withMessages(['items' => 'Uno de los productos ya no está disponible.']);
            $presentation = null;
            if (! empty($line['presentacion_id'])) $presentation = $product->presentaciones()->where('estado', true)->find($line['presentacion_id']);
            if (! empty($line['presentacion_id']) && ! $presentation) throw ValidationException::withMessages(['items' => 'Una presentación ya no está disponible.']);
            $quantity = (float) ($line['cantidad'] ?? 0);
            if ($quantity <= 0 || $quantity > 999999 || strlen((string) ($line['cantidad'] ?? '')) > 10) throw ValidationException::withMessages(['items' => 'Las cantidades deben ser mayores que cero.']);
            $equivalence = $presentation ? (float) $presentation->unidades_equivalentes : 1;
            $base = $quantity * $equivalence;
            $totals[$product->id] = ($totals[$product->id] ?? 0) + $base;
            $price = $presentation ? (float) $presentation->precio_venta : (float) $product->precio_venta;
            $items[] = ['producto' => $product, 'presentacion' => $presentation, 'cantidad' => $quantity, 'equivalencia' => $equivalence, 'precio' => $price, 'subtotal' => $quantity * $price];
        }
        foreach ($totals as $productId => $base) if ($base > (float) Producto::find($productId)->stock_actual + .0005) throw ValidationException::withMessages(['items' => 'La selección supera las existencias disponibles.']);
        return ['items' => $items, 'total' => collect($items)->sum('subtotal')];
    }

    public function whatsapp(string $number): ?string
    {
        $digits = preg_replace('/\D+/', '', $number);
        if (str_starts_with($digits, '504')) $digits = substr($digits, 3);
        return strlen($digits) === 8 ? '504'.$digits : null;
    }
}
