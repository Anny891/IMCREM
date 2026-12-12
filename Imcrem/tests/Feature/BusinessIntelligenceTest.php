<?php

namespace Tests\Feature;

use App\Models\{Empresa,EmpresaModulo,Modulo,Permiso,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class BusinessIntelligenceTest extends TestCase
{
    use RefreshDatabase;
    private User $admin;
    protected function setUp(): void
    {
        parent::setUp(); $super = User::factory()->create(['rol' => 'superadmin', 'estado' => true]); Auth::setUser($super);
        $company = Empresa::forceCreate(['nombre' => 'Empresa BI', 'rubro' => 'Comercio', 'departamento' => 'Cortés', 'municipio' => 'Choloma', 'telefono' => '99999999', 'slug' => 'empresa-bi', 'estado' => true]);
        foreach (['gestion_financiera' => ['consultar_ganancias', 'consultar_reportes_financieros'], 'inteligencia_empresarial' => ['consultar_indicadores_empresariales']] as $code => $permissions) { $module = Modulo::forceCreate(['codigo' => $code, 'nombre' => $code, 'descripcion' => $code, 'estado' => true]); EmpresaModulo::forceCreate(['empresa_id' => $company->id, 'modulo_id' => $module->id, 'habilitado' => true]); foreach ($permissions as $permission) Permiso::forceCreate(['modulo_id' => $module->id, 'codigo' => $code.'.'.$permission, 'nombre' => $permission, 'descripcion' => $permission, 'estado' => true, 'predeterminado_empleado' => false]); }
        $this->admin = User::factory()->create(['rol' => 'admin', 'empresa_id' => $company->id, 'estado' => true]); Auth::setUser($this->admin);
    }
    public function test_ganancias_sin_operaciones_devuelve_ceros_sin_error(): void { $this->actingAs($this->admin, 'sanctum')->getJson('/api/inteligencia/ganancias?periodo=mes')->assertOk()->assertJsonPath('income', 0)->assertJsonPath('operating', 0); }
}
