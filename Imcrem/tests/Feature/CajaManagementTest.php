<?php

namespace Tests\Feature;

use App\Models\{Categoria, Empresa, EmpresaModulo, Modulo, Permiso, Producto, User, Venta};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class CajaManagementTest extends TestCase
{
    use RefreshDatabase;
    private User $admin;
    private Producto $product;

    protected function setUp(): void
    {
        parent::setUp();
        $super = User::factory()->create(['rol' => 'superadmin', 'estado' => true]);
        Auth::setUser($super);
        $e = Empresa::forceCreate(['nombre' => 'Empresa caja', 'rubro' => 'Comercio', 'departamento' => 'Cortés', 'municipio' => 'Choloma', 'telefono' => '99999999', 'slug' => 'empresa-caja', 'estado' => true, 'control_caja' => true]);
        $m = Modulo::forceCreate(['codigo' => 'ventas_caja_cotizaciones', 'nombre' => 'Ventas y caja', 'descripcion' => 'Caja', 'estado' => true]);
        EmpresaModulo::forceCreate(['empresa_id' => $e->id, 'modulo_id' => $m->id, 'habilitado' => true]);
        foreach (['consultar_ventas', 'registrar_ventas', 'consultar_caja', 'abrir_caja', 'cerrar_caja', 'registrar_movimientos_caja'] as $c) Permiso::forceCreate(['modulo_id' => $m->id, 'codigo' => 'ventas_caja_cotizaciones.' . $c, 'nombre' => $c, 'descripcion' => $c, 'estado' => true, 'predeterminado_empleado' => true]);
        $this->admin = User::factory()->create(['rol' => 'admin', 'empresa_id' => $e->id, 'estado' => true]);
        $cat = Categoria::forceCreate(['empresa_id' => $e->id, 'nombre' => 'Abarrotes', 'estado' => true]);
        $this->product = Producto::forceCreate(['empresa_id' => $e->id, 'categoria_id' => $cat->id, 'nombre' => 'Chocolate', 'codigo' => 'CHO-C', 'unidad_medida' => 'Unidad', 'precio_venta' => 20, 'costo_promedio' => 10, 'stock_actual' => 30, 'estado' => true]);
    }

    public function test_no_permite_venta_sin_caja_abierta(): void
    {
        $this->actingAs($this->admin, 'sanctum')->withHeader('Idempotency-Key', 'caja-sin-apertura')->postJson('/api/ventas', ['metodo_pago' => 'transferencia', 'detalles' => [['producto_id' => $this->product->id, 'cantidad' => 1, 'precio_confirmado' => 20]]])->assertUnprocessable()->assertJsonPath('message', 'No existe una caja abierta para confirmar la venta.');
        $this->assertDatabaseCount('ventas', 0);
    }

    public function test_venta_funciona_con_control_de_caja_desactivado(): void
    {
        Empresa::whereKey($this->admin->empresa_id)->update(['control_caja' => false]);
        $this->actingAs($this->admin, 'sanctum')->withHeader('Idempotency-Key', 'caja-desactivada')->postJson('/api/ventas', ['metodo_pago' => 'transferencia', 'detalles' => [['producto_id' => $this->product->id, 'cantidad' => 1, 'precio_confirmado' => 20]]])->assertCreated();
        $this->assertDatabaseHas('ventas', ['caja_id' => null]);
    }

    public function test_venta_efectivo_crea_movimiento_y_asocia_caja(): void
    {
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/caja/abrir', ['efectivo_inicial' => 100])->assertCreated();
        $this->actingAs($this->admin, 'sanctum')->withHeader('Idempotency-Key', 'caja-efectivo')->postJson('/api/ventas', ['metodo_pago' => 'efectivo', 'efectivo_recibido' => 150, 'detalles' => [['producto_id' => $this->product->id, 'cantidad' => 2, 'precio_confirmado' => 20]]])->assertCreated();
        $sale = Venta::first();
        $this->assertNotNull($sale->caja_id);
        $this->assertDatabaseHas('movimientos_caja', ['venta_id' => $sale->id, 'tipo' => 'entrada', 'monto' => '40.00']);
    }

    public function test_transferencia_no_incrementa_efectivo(): void
    {
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/caja/abrir', ['efectivo_inicial' => 100])->assertCreated();
        $this->actingAs($this->admin, 'sanctum')->withHeader('Idempotency-Key', 'caja-transferencia')->postJson('/api/ventas', ['metodo_pago' => 'transferencia', 'detalles' => [['producto_id' => $this->product->id, 'cantidad' => 1, 'precio_confirmado' => 20]]])->assertCreated();
        $this->assertDatabaseCount('movimientos_caja', 0);
    }

    public function test_movimientos_y_cierre_exigen_efectivo_disponible_y_observacion(): void
    {
        $api = $this->actingAs($this->admin, 'sanctum');
        $api->postJson('/api/caja/abrir', ['efectivo_inicial' => 100])->assertCreated();
        $api->postJson('/api/caja/movimientos', ['tipo' => 'salida', 'concepto' => 'Retiro', 'monto' => 101])->assertUnprocessable();
        $api->postJson('/api/caja/movimientos', ['tipo' => 'entrada', 'concepto' => 'Fondo', 'monto' => 50])->assertCreated();
        $api->postJson('/api/caja/cerrar', ['efectivo_contado' => 149])->assertUnprocessable();
        $api->postJson('/api/caja/cerrar', ['efectivo_contado' => 149, 'observaciones' => 'Diferencia verificada'])->assertOk();
        $this->assertDatabaseHas('cajas', ['estado' => 'cerrada', 'diferencia' => '-1.00']);
    }

    public function test_no_se_pueden_abrir_dos_cajas_en_la_misma_empresa(): void
    {
        $api = $this->actingAs($this->admin, 'sanctum');
        $api->postJson('/api/caja/abrir', ['efectivo_inicial' => 0])->assertCreated();
        $api->postJson('/api/caja/abrir', ['efectivo_inicial' => 0])->assertUnprocessable();
        $this->assertDatabaseCount('cajas', 1);
    }

    public function test_cierra_caja_en_cero_sin_movimientos(): void
    {
        $api = $this->actingAs($this->admin, 'sanctum');
        $api->postJson('/api/caja/abrir', ['efectivo_inicial' => 0])->assertCreated();
        $api->postJson('/api/caja/cerrar', ['efectivo_contado' => 0])->assertOk()->assertJsonPath('diferencia', '0.00');
        $this->assertDatabaseHas('cajas', ['estado' => 'cerrada', 'efectivo_inicial' => '0.00', 'efectivo_contado' => '0.00', 'diferencia' => '0.00']);
    }

    public function test_rechaza_efectivo_contado_vacio_y_negativo(): void
    {
        $api = $this->actingAs($this->admin, 'sanctum');
        $api->postJson('/api/caja/abrir', ['efectivo_inicial' => 0])->assertCreated();
        $api->postJson('/api/caja/cerrar', [])->assertUnprocessable();
        $api->postJson('/api/caja/cerrar', ['efectivo_contado' => -1])->assertUnprocessable();
        $this->assertDatabaseHas('cajas', ['estado' => 'abierta']);
    }
}
