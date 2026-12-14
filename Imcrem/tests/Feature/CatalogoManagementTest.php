<?php

namespace Tests\Feature;

use App\Models\{Categoria,Empresa,EmpresaModulo,Modulo,Permiso,PresentacionProducto,Producto,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class CatalogoManagementTest extends TestCase
{
    use RefreshDatabase;
    private Empresa $empresa;
    private Producto $producto;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $super = User::factory()->create(['rol' => 'superadmin', 'estado' => true]); Auth::setUser($super);
        $this->empresa = Empresa::forceCreate(['nombre' => 'Dulcería Vida', 'rubro' => 'Comercio', 'departamento' => 'Cortés', 'municipio' => 'Choloma', 'telefono' => '99999999', 'slug' => 'dulceria-vida', 'catalogo_activo' => true, 'estado' => true]);
        $module = Modulo::forceCreate(['codigo' => 'gestion_comercial', 'nombre' => 'Gestión comercial', 'descripcion' => 'Catálogo', 'estado' => true]);
        EmpresaModulo::forceCreate(['empresa_id' => $this->empresa->id, 'modulo_id' => $module->id, 'habilitado' => true]);
        foreach (['configurar_catalogo_publico', 'compartir_catalogo_publico'] as $code) Permiso::forceCreate(['modulo_id' => $module->id, 'codigo' => 'gestion_comercial.'.$code, 'nombre' => $code, 'descripcion' => $code, 'estado' => true, 'predeterminado_empleado' => false]);
        $this->admin = User::factory()->create(['rol' => 'admin', 'empresa_id' => $this->empresa->id, 'estado' => true]); Auth::setUser($this->admin);
        $category = Categoria::forceCreate(['empresa_id' => $this->empresa->id, 'nombre' => 'Dulces', 'estado' => true]);
        $this->producto = Producto::forceCreate(['empresa_id' => $this->empresa->id, 'categoria_id' => $category->id, 'codigo' => 'CHO-1', 'nombre' => 'Chocolate', 'unidad_medida' => 'Unidad', 'precio_venta' => 20, 'costo_promedio' => 10, 'stock_actual' => 5, 'visible_catalogo' => true, 'estado' => true]);
    }

    public function test_catalogo_publico_no_expone_costos(): void
    {
        $this->get('/catalogo/'.$this->empresa->slug)->assertOk()->assertSee('Chocolate')->assertDontSee('costo_promedio');
    }

    public function test_validacion_publica_rechaza_stock_excedido_sin_modificarlo(): void
    {
        $this->postJson('/api/catalogo/'.$this->empresa->slug.'/validar', ['items' => [['producto_id' => $this->producto->id, 'cantidad' => 6]]])->assertUnprocessable();
        $this->assertDatabaseHas('productos', ['id' => $this->producto->id, 'stock_actual' => '5.000']);
    }

    public function test_catalogo_muestra_existencias_y_confirmacion_integrada(): void
    {
        $this->get('/catalogo/'.$this->empresa->slug)->assertOk()
            ->assertSee('Disponible: 5 Unidad')->assertSee('¿Vaciar tu selección?')
            ->assertSee('data-clear-modal', false);
    }

    public function test_validacion_acumula_unidades_de_presentaciones_y_base(): void
    {
        $presentation = PresentacionProducto::forceCreate(['producto_id' => $this->producto->id, 'nombre' => 'Caja', 'unidades_equivalentes' => 2, 'precio_venta' => 35, 'estado' => true, 'created_by' => $this->admin->id]);
        $this->postJson('/api/catalogo/'.$this->empresa->slug.'/validar', ['items' => [
            ['producto_id' => $this->producto->id, 'presentacion_id' => $presentation->id, 'cantidad' => 2],
            ['producto_id' => $this->producto->id, 'cantidad' => 2],
        ]])->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertDatabaseHas('productos', ['id' => $this->producto->id, 'stock_actual' => '5.000']);
    }

    public function test_admin_puede_ver_y_desactivar_catalogo(): void
    {
        $this->actingAs($this->admin)->get(route('catalogo.index'))->assertOk()->assertSee('Mi catálogo');
        $this->actingAs($this->admin)->patch(route('catalogo.toggle'), ['catalogo_activo' => 0])->assertRedirect();
        $this->assertDatabaseHas('empresas', ['id' => $this->empresa->id, 'catalogo_activo' => 0]);
    }

    public function test_admin_publica_y_oculta_producto_desde_el_catalogo(): void
    {
        $this->actingAs($this->admin)->patch(route('catalogo.visibility', $this->producto->id), ['visible_catalogo' => 0])->assertRedirect();
        $this->get('/catalogo/'.$this->empresa->slug)->assertDontSee('Chocolate');
        $this->actingAs($this->admin)->patch(route('catalogo.visibility', $this->producto->id), ['visible_catalogo' => 1])->assertRedirect();
        $this->get('/catalogo/'.$this->empresa->slug)->assertSee('Chocolate');
    }
}
