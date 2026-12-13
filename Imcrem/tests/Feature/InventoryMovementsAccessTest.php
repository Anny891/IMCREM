<?php

namespace Tests\Feature;

use App\Models\{Categoria,Empleado,Empresa,EmpresaModulo,Modulo,MovimientoInventario,Permiso,Producto,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class InventoryMovementsAccessTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;
    private User $inventory;
    private User $seller;

    protected function setUp(): void
    {
        parent::setUp();
        $super = User::factory()->create(['rol' => 'superadmin', 'estado' => true]);
        Auth::setUser($super);
        $this->empresa = Empresa::forceCreate(['nombre' => 'Empresa inventario', 'rubro' => 'Comercio', 'departamento' => 'Cortés', 'municipio' => 'Choloma', 'telefono' => '99999999', 'slug' => 'empresa-inventario', 'estado' => true]);
        $module = Modulo::forceCreate(['codigo' => 'compras_inventario', 'nombre' => 'Compras e inventario', 'descripcion' => 'Inventario', 'estado' => true]);
        EmpresaModulo::forceCreate(['empresa_id' => $this->empresa->id, 'modulo_id' => $module->id, 'habilitado' => true]);
        foreach (['consultar_productos_existencias', 'consultar_movimientos_inventario'] as $code) Permiso::forceCreate(['modulo_id' => $module->id, 'codigo' => 'compras_inventario.'.$code, 'nombre' => $code, 'descripcion' => $code, 'estado' => true, 'predeterminado_empleado' => true]);
        $this->inventory = User::factory()->create(['rol' => 'empleado', 'empresa_id' => $this->empresa->id, 'estado' => true, 'username' => 'inventario_test']);
        Empleado::forceCreate(['empresa_id' => $this->empresa->id, 'user_id' => $this->inventory->id, 'dni' => '0801199012345', 'nombre' => 'Encargado', 'telefono' => '99999999', 'cargo' => 'Encargado de inventario', 'fecha_contratacion' => '2026-01-01', 'salario_base' => 1000, 'frecuencia_pago' => 'mensual', 'estado' => true]);
        $this->seller = User::factory()->create(['rol' => 'empleado', 'empresa_id' => $this->empresa->id, 'estado' => true, 'username' => 'vendedor_test']);
        Empleado::forceCreate(['empresa_id' => $this->empresa->id, 'user_id' => $this->seller->id, 'dni' => '0801199012346', 'nombre' => 'Vendedor', 'telefono' => '99999998', 'cargo' => 'Vendedor/Cajero', 'fecha_contratacion' => '2026-01-01', 'salario_base' => 1000, 'frecuencia_pago' => 'mensual', 'estado' => true]);
        $category = Categoria::forceCreate(['empresa_id' => $this->empresa->id, 'nombre' => 'Pruebas', 'estado' => true]);
        $product = Producto::forceCreate(['empresa_id' => $this->empresa->id, 'categoria_id' => $category->id, 'nombre' => 'Producto de prueba', 'codigo' => 'MOV-1', 'unidad_medida' => 'Unidad', 'precio_venta' => 10, 'costo_promedio' => 5, 'stock_actual' => 4, 'stock_minimo' => 1, 'estado' => true]);
        MovimientoInventario::forceCreate(['empresa_id' => $this->empresa->id, 'producto_id' => $product->id, 'user_id' => $this->inventory->id, 'tipo_movimiento' => 'ajuste_entrada', 'cantidad' => 2, 'stock_anterior' => 2, 'stock_resultante' => 4, 'costo_unitario' => 5, 'motivo' => 'Prueba de trazabilidad', 'created_by' => $this->inventory->id]);
    }

    public function test_encargado_de_inventario_consulta_movimientos_web_y_api(): void
    {
        $this->actingAs($this->inventory)->get('/inventario/movimientos')->assertOk()->assertSee('Producto de prueba')->assertSee('2');
        $this->actingAs($this->inventory, 'sanctum')->getJson('/api/inventario/movimientos')->assertOk()->assertJsonPath('data.0.tipo_movimiento', 'ajuste_entrada');
    }

    public function test_vendedor_no_puede_consultar_movimientos(): void
    {
        $this->actingAs($this->seller)->get('/inventario/movimientos')->assertForbidden();
        $this->actingAs($this->seller, 'sanctum')->getJson('/api/inventario/movimientos')->assertForbidden();
    }
}
