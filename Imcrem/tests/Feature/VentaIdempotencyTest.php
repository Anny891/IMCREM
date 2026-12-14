<?php

namespace Tests\Feature;

use App\Models\{Categoria, Empresa, EmpresaModulo, Modulo, Permiso, Producto, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class VentaIdempotencyTest extends TestCase
{
    use RefreshDatabase;
    private User $admin;
    private Producto $product;

    protected function setUp(): void
    {
        parent::setUp();
        Auth::setUser(User::factory()->create(['rol' => 'superadmin', 'estado' => true]));
        $company = Empresa::forceCreate(['nombre' => 'Empresa idempotencia', 'rubro' => 'Comercio', 'departamento' => 'Cortes', 'municipio' => 'Choloma', 'telefono' => '99999999', 'slug' => 'empresa-idempotencia', 'estado' => true, 'control_caja' => true]);
        $module = Modulo::forceCreate(['codigo' => 'ventas_caja_cotizaciones', 'nombre' => 'Ventas', 'descripcion' => 'Ventas', 'estado' => true]);
        EmpresaModulo::forceCreate(['empresa_id' => $company->id, 'modulo_id' => $module->id, 'habilitado' => true]);
        foreach (['registrar_ventas', 'consultar_ventas', 'abrir_caja', 'cerrar_caja'] as $code) Permiso::forceCreate(['modulo_id' => $module->id, 'codigo' => 'ventas_caja_cotizaciones.' . $code, 'nombre' => $code, 'descripcion' => $code, 'estado' => true, 'predeterminado_empleado' => true]);
        $this->admin = User::factory()->create(['rol' => 'admin', 'empresa_id' => $company->id, 'estado' => true]);
        Auth::setUser($this->admin);
        $category = Categoria::forceCreate(['empresa_id' => $company->id, 'nombre' => 'Pruebas', 'estado' => true]);
        $this->product = Producto::forceCreate(['empresa_id' => $company->id, 'categoria_id' => $category->id, 'nombre' => 'Producto idempotente', 'codigo' => 'IDEM-1', 'unidad_medida' => 'Unidad', 'precio_venta' => 20, 'costo_promedio' => 10, 'stock_actual' => 3, 'estado' => true]);
    }

    public function test_web_api_y_reenvios_despues_de_agotar_stock_y_cerrar_caja(): void
    {
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/caja/abrir', ['efectivo_inicial' => 100])->assertCreated();
        $payload = ['metodo_pago' => 'efectivo', 'efectivo_recibido' => 100, 'detalles' => [['producto_id' => $this->product->id, 'cantidad' => 1, 'precio_confirmado' => 20]]];
        $first = $this->actingAs($this->admin, 'sanctum')->withHeader('Idempotency-Key', 'operacion-api')->postJson('/api/ventas', $payload);
        $first->assertCreated();
        $this->actingAs($this->admin, 'sanctum')->withHeader('Idempotency-Key', 'operacion-api')->postJson('/api/ventas', $payload)->assertCreated();
        $this->actingAs($this->admin)->post(route('ventas.store'), array_merge($payload, ['idempotency_key' => 'operacion-web']))->assertRedirect();
        $this->actingAs($this->admin)->post(route('ventas.store'), array_merge($payload, ['idempotency_key' => 'operacion-web']))->assertRedirect();
        $this->actingAs($this->admin, 'sanctum')->withHeader('Idempotency-Key', 'operacion-independiente')->postJson('/api/ventas', $payload)->assertCreated();
        $this->assertDatabaseCount('ventas', 3);
        $this->assertDatabaseHas('productos', ['id' => $this->product->id, 'stock_actual' => '0.000']);
        $this->assertDatabaseCount('movimientos_inventario', 3);
        $this->assertDatabaseCount('movimientos_caja', 3);
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/caja/cerrar', ['efectivo_contado' => 160, 'observaciones' => 'Prueba idempotencia'])->assertOk();
        $this->actingAs($this->admin, 'sanctum')->withHeader('Idempotency-Key', 'operacion-api')->postJson('/api/ventas', $payload)->assertCreated();
        $this->actingAs($this->admin, 'sanctum')->withHeader('Idempotency-Key', 'operacion-web')->postJson('/api/ventas', $payload)->assertCreated();
        $this->assertDatabaseCount('ventas', 3);
        $this->assertDatabaseCount('movimientos_inventario', 3);
        $this->assertDatabaseCount('movimientos_caja', 3);
        $different = ['metodo_pago' => 'efectivo', 'efectivo_recibido' => 100, 'detalles' => [['producto_id' => $this->product->id, 'cantidad' => 2, 'precio_confirmado' => 20]]];
        $this->actingAs($this->admin, 'sanctum')->withHeader('Idempotency-Key', 'operacion-api')->postJson('/api/ventas', $different)->assertUnprocessable()->assertJsonPath('message', 'La clave de operación ya fue usada con datos diferentes.');
    }

    public function test_api_sin_identificador_es_rechazada(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/ventas', ['metodo_pago' => 'transferencia', 'detalles' => [['producto_id' => $this->product->id, 'cantidad' => 1, 'precio_confirmado' => 20]]]);
        $response->assertUnprocessable()->assertJsonValidationErrors('idempotency_key');
        $this->assertDatabaseCount('ventas', 0);
    }
}
