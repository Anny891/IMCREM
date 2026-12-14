<?php

namespace Tests\Feature;

use App\Models\{Categoria, Cliente, Empresa, EmpresaModulo, Modulo, Permiso, Producto, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ClientSelectionValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Cliente $client;
    private Producto $product;

    protected function setUp(): void
    {
        parent::setUp();
        Auth::setUser(User::factory()->create(['rol' => 'superadmin', 'estado' => true]));
        $company = Empresa::forceCreate(['nombre' => 'Empresa validacion', 'rubro' => 'Comercio', 'departamento' => 'Cortes', 'municipio' => 'Choloma', 'telefono' => '99999999', 'slug' => 'empresa-validacion', 'estado' => true]);
        $module = Modulo::forceCreate(['codigo' => 'ventas_caja_cotizaciones', 'nombre' => 'Ventas', 'descripcion' => 'Ventas', 'estado' => true]);
        EmpresaModulo::forceCreate(['empresa_id' => $company->id, 'modulo_id' => $module->id, 'habilitado' => true]);
        foreach (['crear_cotizaciones', 'registrar_ventas'] as $code) Permiso::forceCreate(['modulo_id' => $module->id, 'codigo' => 'ventas_caja_cotizaciones.'.$code, 'nombre' => $code, 'descripcion' => $code, 'estado' => true, 'predeterminado_empleado' => true]);
        $this->admin = User::factory()->create(['rol' => 'admin', 'empresa_id' => $company->id, 'estado' => true]);
        Auth::setUser($this->admin);
        $category = Categoria::forceCreate(['empresa_id' => $company->id, 'nombre' => 'General', 'estado' => true]);
        $this->product = Producto::forceCreate(['empresa_id' => $company->id, 'categoria_id' => $category->id, 'nombre' => 'Producto', 'codigo' => 'PV-1', 'unidad_medida' => 'Unidad', 'precio_venta' => 10, 'costo_promedio' => 5, 'stock_actual' => 4, 'estado' => true]);
        $this->client = Cliente::forceCreate(['empresa_id' => $company->id, 'nombre' => 'Cliente registrado', 'telefono' => '99999991', 'rtn' => '08011990123456', 'clasificacion' => 'regular', 'estado' => true]);
    }

    public function test_api_usa_la_identidad_del_cliente_registrado_y_no_el_nombre_ocasional(): void
    {
        $quote = $this->actingAs($this->admin, 'sanctum')->postJson('/api/cotizaciones', ['cliente_id' => $this->client->id, 'nombre_cliente' => 'Nombre ocasional incorrecto', 'fecha_vencimiento' => now('America/Tegucigalpa')->addDays(5)->format('Y-m-d'), 'detalles' => [['producto_id' => $this->product->id, 'cantidad' => 1]]]);
        $quote->assertCreated();
        $this->assertDatabaseHas('cotizaciones', ['cliente_id' => $this->client->id, 'nombre_cliente' => 'Cliente registrado']);

        $sale = $this->actingAs($this->admin, 'sanctum')->withHeader('Idempotency-Key', 'cliente-registrado')->postJson('/api/ventas', ['cliente_id' => $this->client->id, 'nombre_cliente' => 'Nombre ocasional incorrecto', 'metodo_pago' => 'transferencia', 'detalles' => [['producto_id' => $this->product->id, 'cantidad' => 1, 'precio_confirmado' => 10]]]);
        $sale->assertCreated();
        $this->assertDatabaseHas('ventas', ['cliente_id' => $this->client->id, 'nombre_cliente' => 'Cliente registrado']);
    }

    public function test_api_rechaza_cliente_de_otra_empresa(): void
    {
        $other = Empresa::forceCreate(['nombre' => 'Empresa externa', 'rubro' => 'Comercio', 'departamento' => 'Cortes', 'municipio' => 'Choloma', 'telefono' => '88888888', 'slug' => 'empresa-externa-validacion', 'estado' => true]);
        Auth::setUser($this->admin);
        $external = Cliente::forceCreate(['empresa_id' => $other->id, 'nombre' => 'Cliente externo', 'telefono' => '77777777', 'clasificacion' => 'regular', 'estado' => true]);
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/cotizaciones', ['cliente_id' => $external->id, 'fecha_vencimiento' => now('America/Tegucigalpa')->addDays(5)->format('Y-m-d'), 'detalles' => [['producto_id' => $this->product->id, 'cantidad' => 1]]])->assertUnprocessable();
    }
}
