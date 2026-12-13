<?php

namespace Tests\Feature;

use App\Models\{Categoria, Cliente, Empresa, EmpresaModulo, Modulo, Permiso, Producto, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class CotizacionClientAutofillTest extends TestCase
{
    use RefreshDatabase;

    public function test_nueva_cotizacion_expone_solo_clientes_de_la_empresa_con_sus_datos(): void
    {
        Auth::setUser(User::factory()->create(['rol' => 'superadmin', 'estado' => true]));
        $company = Empresa::forceCreate(['nombre' => 'Empresa local', 'rubro' => 'Comercio', 'departamento' => 'Cortes', 'municipio' => 'Choloma', 'telefono' => '99999999', 'slug' => 'empresa-autofill', 'estado' => true]);
        $module = Modulo::forceCreate(['codigo' => 'ventas_caja_cotizaciones', 'nombre' => 'Ventas', 'descripcion' => 'Ventas', 'estado' => true]);
        EmpresaModulo::forceCreate(['empresa_id' => $company->id, 'modulo_id' => $module->id, 'habilitado' => true]);
        Permiso::forceCreate(['modulo_id' => $module->id, 'codigo' => 'ventas_caja_cotizaciones.crear_cotizaciones', 'nombre' => 'Crear', 'descripcion' => 'Crear', 'estado' => true, 'predeterminado_empleado' => true]);
        $user = User::factory()->create(['rol' => 'admin', 'empresa_id' => $company->id, 'estado' => true]);
        $category = Categoria::forceCreate(['empresa_id' => $company->id, 'nombre' => 'General', 'estado' => true]);
        Producto::forceCreate(['empresa_id' => $company->id, 'categoria_id' => $category->id, 'nombre' => 'Producto', 'codigo' => 'P-1', 'unidad_medida' => 'Unidad', 'precio_venta' => 10, 'costo_promedio' => 5, 'stock_actual' => 2, 'estado' => true]);
        Cliente::forceCreate(['empresa_id' => $company->id, 'nombre' => 'Cliente local', 'telefono' => '99999991', 'rtn' => '08011990123456', 'clasificacion' => 'regular', 'estado' => true]);
        $other = Empresa::forceCreate(['nombre' => 'Otra empresa', 'rubro' => 'Comercio', 'departamento' => 'Cortes', 'municipio' => 'Choloma', 'telefono' => '88888888', 'slug' => 'empresa-externa', 'estado' => true]);
        Cliente::forceCreate(['empresa_id' => $other->id, 'nombre' => 'Cliente externo', 'telefono' => '77777777', 'rtn' => '08011990123457', 'clasificacion' => 'regular', 'estado' => true]);

        $response = $this->actingAs($user)->get(route('cotizaciones.create'));

        $response->assertOk()->assertSee('data-quote-clients')->assertSee('99999991')->assertSee('08011990123456')->assertDontSee('77777777')->assertDontSee('08011990123457');
    }
}
