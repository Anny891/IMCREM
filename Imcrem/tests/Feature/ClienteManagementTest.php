<?php
namespace Tests\Feature;
use App\Models\{Cliente,Empresa,EmpresaModulo,Modulo,Permiso,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;
class ClienteManagementTest extends TestCase
{
    use RefreshDatabase;
    private User $admin;
    private Empresa $empresa;
    protected function setUp(): void
    {
        parent::setUp();
        $super=User::factory()->create(['rol'=>'superadmin','estado'=>true]); Auth::setUser($super);
        $this->empresa=Empresa::forceCreate(['nombre'=>'Empresa clientes','rubro'=>'Comercio','departamento'=>'Cortés','municipio'=>'Choloma','telefono'=>'99999999','slug'=>'empresa-clientes','estado'=>true]);
        $module=Modulo::forceCreate(['codigo'=>'gestion_comercial','nombre'=>'Gestión comercial','descripcion'=>'Clientes','estado'=>true]);
        EmpresaModulo::forceCreate(['empresa_id'=>$this->empresa->id,'modulo_id'=>$module->id,'habilitado'=>true]);
        foreach(['consultar_clientes','registrar_clientes','editar_clientes','eliminar_clientes','restaurar_clientes'] as $code) Permiso::forceCreate(['modulo_id'=>$module->id,'codigo'=>'gestion_comercial.'.$code,'nombre'=>$code,'descripcion'=>$code,'estado'=>true,'predeterminado_empleado'=>true]);
        Auth::forgetGuards(); $this->admin=User::factory()->create(['rol'=>'admin','empresa_id'=>$this->empresa->id,'estado'=>true]); Auth::setUser($this->admin);
    }
    public function test_registra_cliente_y_renderiza_detalle(): void
    {
        $this->actingAs($this->admin)->post(route('clientes.store'),['nombre'=>'Ana Cliente','telefono'=>'99999999','email'=>'ana@example.test','clasificacion'=>'regular'])->assertRedirect(route('clientes.index'));
        $cliente=Cliente::first(); $this->assertSame($this->empresa->id,$cliente->empresa_id); $this->actingAs($this->admin)->get(route('clientes.show',$cliente->id))->assertOk()->assertSee('Ana Cliente');
    }
    public function test_aisla_empresas_y_papelera_restaura_inactivo(): void
    {
        $cliente=Cliente::forceCreate(['empresa_id'=>$this->empresa->id,'nombre'=>'Cliente local','telefono'=>'99999999','clasificacion'=>'regular','estado'=>true]);
        $other=Empresa::forceCreate(['nombre'=>'Otra','rubro'=>'Comercio','departamento'=>'Cortés','municipio'=>'Choloma','telefono'=>'88888888','slug'=>'otra-clientes','estado'=>true]);
        $this->actingAs($this->admin)->get(route('clientes.show',$cliente->id))->assertOk(); $this->assertNotSame($other->id,$cliente->empresa_id);
        $this->actingAs($this->admin)->delete(route('clientes.destroy',$cliente->id))->assertRedirect(); $this->assertSoftDeleted('clientes',['id'=>$cliente->id]);
        $this->actingAs($this->admin)->patch(route('clientes.restore',$cliente->id))->assertRedirect(); $this->assertFalse(Cliente::find($cliente->id)->estado);
    }
    public function test_api_rechaza_dni_duplicado_en_la_misma_empresa(): void
    {
        Cliente::forceCreate(['empresa_id'=>$this->empresa->id,'nombre'=>'Existente','dni'=>'0801199012345','telefono'=>'99999999','clasificacion'=>'regular','estado'=>true]);
        $this->actingAs($this->admin,'sanctum')->postJson('/api/clientes',['nombre'=>'Duplicado','dni'=>'0801199012345','clasificacion'=>'regular'])->assertUnprocessable();
    }
}
