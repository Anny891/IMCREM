<?php
namespace Tests\Feature;
use App\Models\{Caja,Empresa,EmpresaModulo,Modulo,Permiso,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;
class BusinessCajaPreferenceTest extends TestCase
{
 use RefreshDatabase;
 private Empresa $empresa;private User $admin;
 protected function setUp(): void {parent::setUp();$super=User::factory()->create(['rol'=>'superadmin','estado'=>true]);Auth::setUser($super);$this->empresa=Empresa::forceCreate(['nombre'=>'Empresa preferencia','rubro'=>'Comercio','departamento'=>'Cortés','municipio'=>'Choloma','telefono'=>'99999999','slug'=>'empresa-preferencia','estado'=>true,'control_caja'=>false]);$module=Modulo::forceCreate(['codigo'=>'ventas_caja_cotizaciones','nombre'=>'Ventas, caja y cotizaciones','descripcion'=>'Operaciones','estado'=>true]);EmpresaModulo::forceCreate(['empresa_id'=>$this->empresa->id,'modulo_id'=>$module->id,'habilitado'=>true]);Permiso::forceCreate(['modulo_id'=>$module->id,'codigo'=>'ventas_caja_cotizaciones.consultar_caja','nombre'=>'Consultar caja','descripcion'=>'Caja','estado'=>true,'predeterminado_empleado'=>false]);$this->admin=User::factory()->create(['rol'=>'admin','empresa_id'=>$this->empresa->id,'estado'=>true]);}
 private function payload(int $value): array {return ['nombre'=>'Empresa preferencia','rubro'=>'Comercio','departamento'=>'Cortés','municipio'=>'Choloma','telefono'=>'99999999','control_caja'=>$value];}
 public function test_admin_activa_control_y_caja_queda_disponible(): void {$this->actingAs($this->admin)->put(route('empresa.configuracion.update'),$this->payload(1))->assertRedirect();$this->assertDatabaseHas('empresas',['id'=>$this->empresa->id,'control_caja'=>1]);$this->assertDatabaseHas('bitacoras',['accion'=>'activar_control_caja']);$this->actingAs($this->admin)->get(route('caja.index'))->assertOk()->assertSee('Abre la caja para comenzar');}
 public function test_admin_puede_desactivar_sin_caja_abierta(): void {$this->empresa->forceFill(['control_caja'=>true])->save();$this->actingAs($this->admin)->put(route('empresa.configuracion.update'),$this->payload(0))->assertRedirect();$this->assertDatabaseHas('empresas',['id'=>$this->empresa->id,'control_caja'=>0]);$this->assertDatabaseHas('bitacoras',['accion'=>'desactivar_control_caja']);}
 public function test_no_desactiva_si_hay_caja_abierta(): void {$this->empresa->forceFill(['control_caja'=>true])->save();Caja::forceCreate(['empresa_id'=>$this->empresa->id,'usuario_apertura_id'=>$this->admin->id,'fecha_apertura'=>now(),'efectivo_inicial'=>100,'estado'=>'abierta']);$this->actingAs($this->admin)->put(route('empresa.configuracion.update'),$this->payload(0))->assertRedirect()->assertSessionHasErrors('control_caja');$this->assertDatabaseHas('empresas',['id'=>$this->empresa->id,'control_caja'=>1]);}
}
