<?php

namespace Tests\Feature;

use App\Models\{Categoria, Empresa, EmpresaModulo, Modulo, Permiso, PresentacionProducto, Producto, User, Venta};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class VentaAuditRegressionTest extends TestCase
{
    use RefreshDatabase;
    private User $admin;
    private Producto $product;

    protected function setUp(): void
    {
        parent::setUp();
        Auth::setUser(User::factory()->create(['rol' => 'superadmin', 'estado' => true]));
        $company = Empresa::forceCreate(['nombre' => 'Empresa auditoria', 'rubro' => 'Comercio', 'departamento' => 'Cortes', 'municipio' => 'Choloma', 'telefono' => '99999999', 'slug' => 'empresa-auditoria', 'estado' => true, 'control_caja' => false]);
        $sales = Modulo::forceCreate(['codigo' => 'ventas_caja_cotizaciones', 'nombre' => 'Ventas', 'descripcion' => 'Ventas', 'estado' => true]);
        $costs = Modulo::forceCreate(['codigo' => 'compras_inventario', 'nombre' => 'Compras', 'descripcion' => 'Compras', 'estado' => true]);
        foreach ([$sales, $costs] as $module) EmpresaModulo::forceCreate(['empresa_id' => $company->id, 'modulo_id' => $module->id, 'habilitado' => true]);
        foreach (['registrar_ventas', 'consultar_ventas', 'aplicar_descuentos'] as $code) Permiso::forceCreate(['modulo_id' => $sales->id, 'codigo' => 'ventas_caja_cotizaciones.' . $code, 'nombre' => $code, 'descripcion' => $code, 'estado' => true, 'predeterminado_empleado' => true]);
        Permiso::forceCreate(['modulo_id' => $costs->id, 'codigo' => 'compras_inventario.consultar_costos_compra', 'nombre' => 'costos', 'descripcion' => 'costos', 'estado' => true, 'predeterminado_empleado' => true]);
        $this->admin = User::factory()->create(['rol' => 'admin', 'empresa_id' => $company->id, 'estado' => true]);
        Auth::setUser($this->admin);
        $category = Categoria::forceCreate(['empresa_id' => $company->id, 'nombre' => 'General', 'estado' => true]);
        $this->product = Producto::forceCreate(['empresa_id' => $company->id, 'categoria_id' => $category->id, 'nombre' => 'Producto auditado', 'codigo' => 'AUD-1', 'unidad_medida' => 'Unidad', 'precio_venta' => 20, 'costo_promedio' => 10, 'stock_actual' => 10, 'estado' => true]);
    }

    public function test_acumula_presentaciones_y_unidades_bajo_bloqueo(): void
    {
        Producto::whereKey($this->product->id)->update(['stock_actual' => 5]);
        $presentation = PresentacionProducto::forceCreate(['producto_id' => $this->product->id, 'nombre' => 'Caja', 'unidades_equivalentes' => 4, 'precio_venta' => 60, 'estado' => true, 'created_by' => $this->admin->id]);
        $response = $this->sale(['operacion' => 'stock-acumulado', 'detalles' => [['producto_id' => $this->product->id, 'presentacion_id' => $presentation->id, 'cantidad' => 1, 'precio_confirmado' => 60], ['producto_id' => $this->product->id, 'cantidad' => 2, 'precio_confirmado' => 20]]]);
        $response->assertUnprocessable()->assertJsonPath('message', 'Existencias insuficientes para Producto auditado.');
        $this->assertDatabaseCount('ventas', 0);
        $this->assertDatabaseHas('productos', ['id' => $this->product->id, 'stock_actual' => '5.000']);
        $this->assertDatabaseCount('movimientos_inventario', 0);
    }

    public function test_precio_desactualizado_rechaza_y_permite_reintento_con_nueva_confirmacion(): void
    {
        Producto::whereKey($this->product->id)->update(['precio_venta' => 25]);
        $this->sale(['operacion' => 'precio-viejo'])->assertUnprocessable()->assertJsonPath('message', 'El precio de un producto cambió. Revisa la venta y confirma nuevamente.');
        $this->assertDatabaseCount('ventas', 0);
        $this->sale(['operacion' => 'precio-viejo', 'detalles' => [['producto_id' => $this->product->id, 'cantidad' => 1, 'precio_confirmado' => 25]]])->assertCreated();
        $this->assertDatabaseHas('ventas', ['total' => '25.00']);
    }

    public function test_descuento_individual_total_requiere_confirmacion_de_bajo_costo(): void
    {
        $data = ['operacion' => 'costo-cero', 'detalles' => [['producto_id' => $this->product->id, 'cantidad' => 1, 'precio_confirmado' => 20, 'descuento_tipo' => 'porcentaje', 'descuento_valor' => 100]]];
        $this->sale($data)->assertUnprocessable()->assertJsonPath('message', 'Confirma la venta con precio inferior al costo.');
        $this->assertDatabaseCount('ventas', 0);
        $this->sale($data + ['confirmar_precio_bajo_costo' => true])->assertCreated();
        $this->assertDatabaseHas('ventas', ['total' => '0.00']);
    }

    public function test_distribucion_general_conserva_los_centavos(): void
    {
        Producto::whereKey($this->product->id)->update(['precio_venta' => 1, 'costo_promedio' => 0]);
        $details = array_fill(0, 3, ['producto_id' => $this->product->id, 'cantidad' => 1, 'precio_confirmado' => 1]);
        $this->sale(['operacion' => 'centavos', 'detalles' => $details, 'descuento_tipo' => 'monto', 'descuento_valor' => .01])->assertCreated();
        $sale = Venta::first();
        $this->assertSame('2.99', $sale->total);
        $this->assertSame('2.99', (string) $sale->detalles()->sum('subtotal'));
        $this->assertSame('0.01', (string) $sale->detalles()->sum('descuento'));
    }

    private function sale(array $data)
    {
        $key = $data['operacion']; unset($data['operacion']);
        $payload = ['metodo_pago' => 'transferencia', 'detalles' => [['producto_id' => $this->product->id, 'cantidad' => 1, 'precio_confirmado' => $this->product->precio_venta]]];
        return $this->actingAs($this->admin, 'sanctum')->withHeader('Idempotency-Key', $key)->postJson('/api/ventas', array_replace($payload, $data));
    }
}
