<?php

namespace Tests\Feature;

use App\Models\{Categoria, Empresa, EmpresaModulo, Modulo, Permiso, Producto, User, Venta};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class VentaManagementTest extends TestCase
{
    use RefreshDatabase;
    private User $admin;
    private Producto $product;

    protected function setUp(): void
    {
        parent::setUp();
        $super = User::factory()->create(['rol' => 'superadmin', 'estado' => true]);
        Auth::setUser($super);
        $e = Empresa::forceCreate(['nombre' => 'Empresa ventas', 'rubro' => 'Comercio', 'departamento' => 'Cortés', 'municipio' => 'Choloma', 'telefono' => '99999999', 'slug' => 'empresa-ventas', 'estado' => true]);
        $m = Modulo::forceCreate(['codigo' => 'ventas_caja_cotizaciones', 'nombre' => 'Ventas', 'descripcion' => 'Ventas', 'estado' => true]);
        EmpresaModulo::forceCreate(['empresa_id' => $e->id, 'modulo_id' => $m->id, 'habilitado' => true]);
        foreach (['consultar_ventas', 'registrar_ventas', 'aplicar_descuentos', 'anular_ventas'] as $c) Permiso::forceCreate(['modulo_id' => $m->id, 'codigo' => 'ventas_caja_cotizaciones.' . $c, 'nombre' => $c, 'descripcion' => $c, 'estado' => true, 'predeterminado_empleado' => true]);
        $this->admin = User::factory()->create(['rol' => 'admin', 'empresa_id' => $e->id, 'estado' => true]);
        Auth::setUser($this->admin);
        $cat = Categoria::forceCreate(['empresa_id' => $e->id, 'nombre' => 'Abarrotes', 'estado' => true]);
        $this->product = Producto::forceCreate(['empresa_id' => $e->id, 'categoria_id' => $cat->id, 'nombre' => 'Chocolate', 'codigo' => 'CHO-1', 'unidad_medida' => 'Unidad', 'precio_venta' => 20, 'costo_promedio' => 10, 'stock_actual' => 10, 'estado' => true]);
    }

    public function test_descuentos_linea_y_general_se_guardan_en_dinero_y_descontan_stock(): void
    {
        $r = $this->actingAs($this->admin, 'sanctum')->withHeader('Idempotency-Key', 'venta-descuentos')->postJson('/api/ventas', ['metodo_pago' => 'transferencia', 'detalles' => [['producto_id' => $this->product->id, 'cantidad' => 2, 'precio_confirmado' => 20, 'descuento_tipo' => 'monto', 'descuento_valor' => 5]], 'descuento_tipo' => 'porcentaje', 'descuento_valor' => 10]);
        $r->assertCreated();
        $this->assertDatabaseHas('ventas', ['subtotal' => '40.00', 'descuento' => '8.50', 'total' => '31.50']);
        $this->assertDatabaseHas('productos', ['id' => $this->product->id, 'stock_actual' => '8.000']);
    }

    public function test_descuento_mayor_al_importe_es_rechazado(): void
    {
        $this->actingAs($this->admin, 'sanctum')->withHeader('Idempotency-Key', 'venta-descuento-invalido')->postJson('/api/ventas', ['metodo_pago' => 'transferencia', 'detalles' => [['producto_id' => $this->product->id, 'cantidad' => 1, 'precio_confirmado' => 20, 'descuento_tipo' => 'monto', 'descuento_valor' => 21]]])->assertUnprocessable();
        $this->assertDatabaseCount('ventas', 0);
    }

    public function test_web_conserva_la_venta_si_falta_efectivo(): void
    {
        $response = $this->actingAs($this->admin)->post(route('ventas.store'), ['idempotency_key' => 'venta-web-efectivo', 'metodo_pago' => 'efectivo', 'detalles' => [['producto_id' => $this->product->id, 'cantidad' => 2, 'precio_confirmado' => 20, 'descuento_tipo' => 'monto', 'descuento_valor' => 1]], 'descuento_tipo' => 'porcentaje', 'descuento_valor' => 5]);
        $response->assertRedirect();
        $response->assertSessionHasErrors('form');
        $this->assertEquals(2, (float) session()->getOldInput('detalles.0.cantidad'));
        $this->assertSame('porcentaje', session()->getOldInput('descuento_tipo'));
        $this->assertDatabaseCount('ventas', 0);
        $this->assertDatabaseHas('productos', ['id' => $this->product->id, 'stock_actual' => '10.000']);
    }

    public function test_anular_reintegra_existencias(): void
    {
        $r = $this->actingAs($this->admin, 'sanctum')->withHeader('Idempotency-Key', 'venta-anular')->postJson('/api/ventas', ['metodo_pago' => 'tarjeta', 'detalles' => [['producto_id' => $this->product->id, 'cantidad' => 2, 'precio_confirmado' => 20]]]);
        $sale = Venta::first();
        $r->assertCreated();
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/ventas/' . $sale->id . '/anular', ['motivo' => 'Error de captura'])->assertOk();
        $this->assertDatabaseHas('productos', ['id' => $this->product->id, 'stock_actual' => '10.000']);
        $this->assertDatabaseHas('ventas', ['id' => $sale->id, 'estado' => 'anulada']);
    }

    public function test_web_conserva_el_segundo_paso_ante_existencias_insuficientes(): void
    {
        $response = $this->actingAs($this->admin)->from(route('ventas.create'))->post(route('ventas.store'), ['idempotency_key' => 'stock-web', 'metodo_pago' => 'transferencia', 'nombre_cliente' => 'Cliente', 'detalles' => [['producto_id' => $this->product->id, 'cantidad' => 11, 'precio_confirmado' => 20, 'descuento_tipo' => 'monto', 'descuento_valor' => 0]]]);
        $this->assertSame(11.0, (float) session()->getOldInput('detalles.0.cantidad'));
        $this->assertSame('transferencia', session()->getOldInput('metodo_pago'));
        $this->followRedirects($response)->assertSee('data-pos-start-step="2"', false)->assertSee('stock-web', false)->assertSee('Existencias insuficientes', false);
        $this->assertDatabaseCount('ventas', 0);
    }
}
