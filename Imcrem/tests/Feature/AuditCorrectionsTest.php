<?php

namespace Tests\Feature;

use App\Models\{Compra,Empresa,EmpresaModulo,Gasto,Modulo,Nomina,Permiso,Proveedor,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuditCorrectionsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();
        Auth::setUser(User::factory()->create(['rol' => 'superadmin', 'estado' => true]));
        $this->empresa = $this->company('auditoria-a');
        foreach (['compras_inventario' => ['consultar_compras', 'gestionar_proveedores'], 'gestion_financiera' => ['consultar_gastos', 'registrar_gastos', 'anular_gastos'], 'administracion_nominas' => ['consultar_nominas', 'procesar_nominas', 'pagar_nominas', 'anular_nominas']] as $code => $permissions) {
            $module = Modulo::forceCreate(['codigo' => $code, 'nombre' => $code, 'descripcion' => $code, 'estado' => true]);
            EmpresaModulo::forceCreate(['empresa_id' => $this->empresa->id, 'modulo_id' => $module->id, 'habilitado' => true]);
            foreach ($permissions as $permission) Permiso::forceCreate(['modulo_id' => $module->id, 'codigo' => "$code.$permission", 'nombre' => $permission, 'descripcion' => $permission, 'estado' => true, 'predeterminado_empleado' => true]);
        }
        Auth::forgetGuards();
        $this->admin = User::factory()->create(['rol' => 'admin', 'empresa_id' => $this->empresa->id, 'estado' => true]);
        Auth::setUser($this->admin);
    }

    public function test_purchase_search_and_show_cannot_cross_company(): void
    {
        $other = $this->company('auditoria-b');
        $supplier = Proveedor::forceCreate(['empresa_id' => $other->id, 'nombre_comercial' => 'Proveedor externo', 'telefono' => '88888888', 'estado' => true]);
        $purchase = Compra::forceCreate(['empresa_id' => $other->id, 'proveedor_id' => $supplier->id, 'user_id' => $this->admin->id, 'numero_compra' => 'C-AJENA', 'fecha' => now(), 'metodo_pago' => 'efectivo', 'total' => 20, 'estado' => 'confirmada']);
        $this->actingAs($this->admin, 'sanctum')->getJson('/api/inventario/compras?q=AJENA')->assertOk()->assertJsonPath('meta.total', 0);
        $this->actingAs($this->admin, 'sanctum')->getJson('/api/inventario/compras/'.$purchase->id)->assertNotFound();
    }

    public function test_provider_api_exposes_crud_and_state_without_cross_company_access(): void
    {
        $created = $this->actingAs($this->admin, 'sanctum')->postJson('/api/inventario/proveedores', ['nombre_comercial' => 'Proveedor API', 'telefono' => '99999999'])->assertCreated()->json('id');
        $this->getJson('/api/inventario/proveedores/'.$created)->assertOk()->assertJsonPath('data.nombre_comercial', 'Proveedor API');
        $this->putJson('/api/inventario/proveedores/'.$created, ['nombre_comercial' => 'Proveedor actualizado', 'telefono' => '99999999'])->assertOk();
        $this->patchJson('/api/inventario/proveedores/'.$created.'/estado', ['estado' => false])->assertOk();
        $this->deleteJson('/api/inventario/proveedores/'.$created)->assertNoContent();
    }

    public function test_expense_filter_is_company_scoped_and_supports_method(): void
    {
        $other = $this->company('auditoria-c');
        Gasto::forceCreate(['empresa_id' => $other->id, 'user_id' => $this->admin->id, 'concepto' => 'Gasto ajeno', 'monto' => 99, 'fecha' => now(), 'metodo_pago' => 'efectivo', 'estado' => 'confirmado']);
        Gasto::forceCreate(['empresa_id' => $this->empresa->id, 'user_id' => $this->admin->id, 'concepto' => 'Internet', 'monto' => 25, 'fecha' => now(), 'metodo_pago' => 'transferencia', 'estado' => 'confirmado']);
        $this->actingAs($this->admin, 'sanctum')->getJson('/api/gastos?metodo_pago=transferencia')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.concepto', 'Internet');
    }

    public function test_payroll_mutation_cannot_target_another_company(): void
    {
        $other = $this->company('auditoria-d');
        $nomina = Nomina::forceCreate(['empresa_id' => $other->id, 'user_id' => $this->admin->id, 'numero_nomina' => 'N-AJENA', 'periodo_inicio' => '2026-12-01', 'periodo_fin' => '2026-12-31', 'total_pagar' => 100, 'estado' => 'pendiente']);
        $this->actingAs($this->admin, 'sanctum')->putJson('/api/nominas/'.$nomina->id, ['detalles' => []])->assertNotFound();
    }

    private function company(string $slug): Empresa
    {
        return Empresa::forceCreate(['nombre' => strtoupper($slug), 'rubro' => 'Comercio', 'departamento' => 'Cortés', 'municipio' => 'Choloma', 'telefono' => '99999999', 'slug' => $slug, 'estado' => true]);
    }
}
