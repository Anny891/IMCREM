<?php

namespace Tests\Feature;

use App\Models\{Categoria, Cotizacion, DetalleCotizacion, Empresa, Producto, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class PublicCotizacionPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_enlace_publico_descarga_un_pdf_independiente(): void
    {
        $admin = User::factory()->create(['rol' => 'superadmin', 'estado' => true]);
        Auth::setUser($admin);
        $company = Empresa::forceCreate(['nombre' => 'Empresa PDF', 'rubro' => 'Comercio', 'departamento' => 'Cortes', 'municipio' => 'Choloma', 'telefono' => '99999999', 'slug' => 'empresa-pdf', 'estado' => true]);
        $category = Categoria::forceCreate(['empresa_id' => $company->id, 'nombre' => 'General', 'estado' => true]);
        $product = Producto::forceCreate(['empresa_id' => $company->id, 'categoria_id' => $category->id, 'nombre' => 'Producto PDF', 'codigo' => 'PDF-1', 'unidad_medida' => 'Unidad', 'precio_venta' => 10, 'costo_promedio' => 5, 'stock_actual' => 1, 'estado' => true]);
        $quote = Cotizacion::forceCreate(['empresa_id' => $company->id, 'user_id' => $admin->id, 'numero_cotizacion' => 'COT-PDF-1', 'nombre_cliente' => 'Cliente PDF', 'fecha' => now(), 'fecha_vencimiento' => now()->addDays(5), 'subtotal' => 10, 'descuento' => 0, 'total' => 10, 'token_publico' => 'token-pdf-test', 'estado' => 'pendiente']);
        DetalleCotizacion::forceCreate(['cotizacion_id' => $quote->id, 'producto_id' => $product->id, 'nombre_producto' => 'Producto PDF', 'nombre_presentacion' => 'Unidad', 'cantidad' => 1, 'unidades_equivalentes' => 1, 'cantidad_base' => 1, 'precio_unitario' => 10, 'costo_unitario_estimado' => 5, 'descuento' => 0, 'subtotal' => 10]);

        $this->get('/cotizacion/token-pdf-test/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
    }
}
