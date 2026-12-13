<?php

namespace Tests\Feature;

use App\Models\{Empleado,Empresa,EmpresaModulo,Modulo,Permiso,User,UsuarioPermiso};
use App\Services\PermisoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class EmployeeAccessProfilesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();
        Auth::setUser(User::factory()->create(['rol' => 'superadmin', 'estado' => true]));
        $company = Empresa::forceCreate(['nombre' => 'Empresa perfiles', 'rubro' => 'Comercio', 'departamento' => 'Cortés', 'municipio' => 'Choloma', 'telefono' => '99999999', 'slug' => 'empresa-perfiles', 'estado' => true]);
        foreach (['ventas_caja_cotizaciones' => ['consultar_ventas', 'registrar_ventas'], 'compras_inventario' => ['consultar_compras', 'consultar_productos_existencias'], 'gestion_comercial' => ['consultar_clientes'], 'gestion_financiera' => ['consultar_ganancias'], 'inteligencia_empresarial' => ['consultar_indicadores_empresariales'], 'administracion_nominas' => ['consultar']] as $code => $permissions) {
            $module = Modulo::forceCreate(['codigo' => $code, 'nombre' => $code, 'descripcion' => $code, 'estado' => true]);
            EmpresaModulo::forceCreate(['empresa_id' => $company->id, 'modulo_id' => $module->id, 'habilitado' => true]);
            foreach ($permissions as $permission) Permiso::forceCreate(['modulo_id' => $module->id, 'codigo' => "$code.$permission", 'nombre' => $permission, 'descripcion' => $permission, 'estado' => true, 'predeterminado_empleado' => true]);
        }
        $this->admin = User::factory()->create(['rol' => 'admin', 'empresa_id' => $company->id, 'estado' => true]);
        Auth::setUser($this->admin);
        $this->employee = User::factory()->create(['rol' => 'empleado', 'empresa_id' => $company->id, 'estado' => true]);
        $record = Empleado::forceCreate(['empresa_id' => $company->id, 'user_id' => $this->employee->id, 'dni' => '0801199012345', 'nombre' => 'Compras', 'telefono' => '99999999', 'cargo' => 'Encargado de compras', 'fecha_contratacion' => '2026-01-01', 'salario_base' => 1000, 'frecuencia_pago' => 'mensual', 'estado' => true]);
        $this->employee->setRelation('empleado', $record);
    }

    public function test_compras_no_hereda_ventas_clientes_ni_finanzas(): void
    {
        $service = app(PermisoService::class);
        $this->assertTrue($service->tienePermiso($this->employee, 'compras_inventario.consultar_compras'));
        $this->assertTrue($service->tienePermiso($this->employee, 'compras_inventario.consultar_productos_existencias'));
        $this->assertFalse($service->tienePermiso($this->employee, 'ventas_caja_cotizaciones.consultar_ventas'));
        $this->assertFalse($service->tienePermiso($this->employee, 'gestion_comercial.consultar_clientes'));
        $this->assertFalse($service->tienePermiso($this->employee, 'gestion_financiera.consultar_ganancias'));
        $this->actingAs($this->employee, 'sanctum')->getJson('/api/ventas')->assertForbidden();
        $this->getJson('/api/inventario/compras')->assertOk();
        $this->actingAs($this->employee)->get('/ventas')->assertForbidden();
        $this->actingAs($this->employee)->get('/clientes')->assertForbidden();
        $this->actingAs($this->employee)->get('/cotizaciones')->assertForbidden();
        $this->actingAs($this->employee)->get('/operaciones')->assertOk()->assertDontSee('Ventas registradas');
        $this->actingAs($this->employee, 'sanctum')->getJson('/api/empresa/dashboard')->assertOk()->assertJsonMissing(['label' => 'Ventas registradas']);
    }

    public function test_decisiones_explicitas_prevalecen_y_admin_conserva_acceso(): void
    {
        $sales = Permiso::where('codigo', 'ventas_caja_cotizaciones.consultar_ventas')->firstOrFail();
        $purchase = Permiso::where('codigo', 'compras_inventario.consultar_compras')->firstOrFail();
        Auth::setUser($this->admin);
        UsuarioPermiso::forceCreate(['user_id' => $this->employee->id, 'permiso_id' => $sales->id, 'permitido' => true]);
        UsuarioPermiso::forceCreate(['user_id' => $this->employee->id, 'permiso_id' => $purchase->id, 'permitido' => false]);
        $service = app(PermisoService::class);
        $this->assertTrue($service->tienePermiso($this->employee, $sales->codigo));
        $this->assertFalse($service->tienePermiso($this->employee, $purchase->codigo));
        $this->assertTrue($service->tienePermiso($this->admin, $sales->codigo));
        $this->assertTrue($service->tienePermiso($this->admin, 'gestion_financiera.consultar_ganancias'));
        $this->actingAs($this->admin)->get('/empresa')->assertOk();
    }
}
