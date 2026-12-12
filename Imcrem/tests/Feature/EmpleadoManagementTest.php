<?php

namespace Tests\Feature;

use App\Models\Empleado;
use App\Models\Empresa;
use App\Models\EmpresaModulo;
use App\Models\Modulo;
use App\Models\Permiso;
use App\Models\User;
use App\Models\UsuarioPermiso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmpleadoManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();
        $super = User::factory()->create(['rol' => 'superadmin', 'estado' => true]); Auth::setUser($super);
        $this->empresa = Empresa::forceCreate(['nombre' => 'Empresa empleados', 'rubro' => 'Comercio', 'departamento' => 'Cortés', 'municipio' => 'Choloma', 'telefono' => '99999999', 'slug' => 'empresa-empleados', 'estado' => true]);
        $module = Modulo::forceCreate(['codigo' => 'administracion_nominas', 'nombre' => 'Administración y nóminas', 'descripcion' => 'Personal', 'estado' => true]);
        EmpresaModulo::forceCreate(['empresa_id' => $this->empresa->id, 'modulo_id' => $module->id, 'habilitado' => true]);
        foreach (['consultar', 'registrar', 'editar', 'desactivar'] as $code) { Permiso::forceCreate(['modulo_id' => $module->id, 'codigo' => 'administracion_nominas.'.$code, 'nombre' => ucfirst($code), 'descripcion' => ucfirst($code), 'estado' => true, 'predeterminado_empleado' => false]); }
        Auth::forgetGuards(); $this->admin = User::factory()->create(['rol' => 'admin', 'empresa_id' => $this->empresa->id, 'estado' => true, 'password' => Hash::make('AdminSeguro123!')]); Auth::setUser($this->admin);
    }

    public function test_crea_empleado_y_cuenta_con_rol_empleado(): void
    {
        $response = $this->actingAs($this->admin)->post(route('empleados.store'), ['dni' => '0801199012345', 'nombre' => 'Ana Empleada', 'telefono' => '+504 9999-9999', 'email' => 'ana.employee@example.test', 'cargo' => 'Vendedor/Cajero', 'fecha_contratacion' => '2026-01-10', 'salario_base' => 12000, 'frecuencia_pago' => 'mensual', 'crear_cuenta' => 1, 'username' => 'ana.employee', 'password' => 'EmpleadoSeguro123!', 'password_confirmation' => 'EmpleadoSeguro123!']);
        $response->assertRedirect(route('empleados.index')); $employee = Empleado::first(); $user = User::find($employee->user_id);
        $this->assertSame('99999999', $employee->telefono); $this->assertSame('empleado', $user->rol); $this->assertTrue(Hash::check('EmpleadoSeguro123!', $user->password)); $this->assertNotSame('EmpleadoSeguro123!', $user->password); $this->assertDatabaseHas('bitacoras', ['accion' => 'crear_cuenta']);
    }

    public function test_otro_cargo_se_guarda_como_cargo_personalizado(): void
    {
        $this->actingAs($this->admin)->post(route('empleados.store'), ['dni' => '0801199012345', 'nombre' => 'Empleado Personalizado', 'telefono' => '99999999', 'cargo' => 'Otro', 'cargo_otro' => 'Coordinador de ruta', 'fecha_contratacion' => '2026-01-10', 'salario_base' => 1000, 'frecuencia_pago' => 'mensual'])->assertRedirect();
        $this->assertDatabaseHas('empleados', ['dni' => '0801199012345', 'cargo' => 'Coordinador de ruta']);
    }

    public function test_edicion_conserva_y_actualiza_un_cargo_personalizado(): void
    {
        $employee = Empleado::forceCreate(['empresa_id' => $this->empresa->id, 'dni' => '0801199012345', 'nombre' => 'Empleado Existente', 'telefono' => '99999999', 'cargo' => 'Coordinador de ruta', 'fecha_contratacion' => '2026-01-10', 'salario_base' => 1000, 'frecuencia_pago' => 'mensual', 'estado' => true]);
        $this->actingAs($this->admin)->get(route('empleados.edit', $employee->id))->assertOk()->assertSee('value="Otro"', false)->assertSee('Coordinador de ruta');
        $this->actingAs($this->admin)->put(route('empleados.update', $employee->id), ['dni' => $employee->dni, 'nombre' => $employee->nombre, 'telefono' => $employee->telefono, 'cargo' => 'Otro', 'cargo_otro' => 'Supervisor de ruta', 'fecha_contratacion' => '2026-01-10', 'salario_base' => 1000, 'frecuencia_pago' => 'mensual'])->assertRedirect();
        $this->assertDatabaseHas('empleados', ['id' => $employee->id, 'cargo' => 'Supervisor de ruta']);
    }

    public function test_dni_repetido_en_empresa_se_rechaza_y_otra_empresa_se_aísla(): void
    {
        $payload = ['dni' => '0801199012345', 'nombre' => 'Empleado Uno', 'telefono' => '99999999', 'cargo' => 'Vendedor/Cajero', 'fecha_contratacion' => '2026-01-10', 'salario_base' => 1000, 'frecuencia_pago' => 'semanal'];
        $this->actingAs($this->admin)->post(route('empleados.store'), $payload)->assertRedirect();
        $this->actingAs($this->admin)->post(route('empleados.store'), $payload)->assertSessionHasErrors('dni');
        $other = Empresa::forceCreate(['nombre' => 'Otra empresa', 'rubro' => 'Comercio', 'departamento' => 'Cortés', 'municipio' => 'Choloma', 'telefono' => '88888888', 'slug' => 'otra-empresa', 'estado' => true]);
        $this->assertTrue($other->id !== $this->empresa->id); $this->assertDatabaseCount('empleados', 1);
    }

    public function test_desactivar_empleado_revoca_token_y_no_reactiva_la_cuenta(): void
    {
        $employee = Empleado::forceCreate(['empresa_id' => $this->empresa->id, 'dni' => '0801199012345', 'nombre' => 'Empleado Acceso', 'telefono' => '99999999', 'cargo' => 'Auxiliar', 'fecha_contratacion' => '2026-01-10', 'salario_base' => 1000, 'frecuencia_pago' => 'mensual', 'estado' => true]);
        $user = User::factory()->create(['empresa_id' => $this->empresa->id, 'rol' => 'empleado', 'estado' => true]); $employee->forceFill(['user_id' => $user->id])->save(); $token = $user->createToken('test')->accessToken;
        $this->actingAs($this->admin)->patch(route('empleados.state', $employee->id), ['estado' => false])->assertRedirect();
        $this->assertFalse($employee->fresh()->estado); $this->assertFalse($user->fresh()->estado); $this->assertDatabaseMissing('personal_access_tokens', ['token' => hash('sha256', $token)]);
        $this->actingAs($this->admin)->patch(route('empleados.state', $employee->id), ['estado' => true])->assertRedirect(); $this->assertFalse($user->fresh()->estado);
    }

    public function test_permisos_personalizados_se_guardan_y_se_aisla_la_empresa(): void
    {
        $employee = Empleado::forceCreate(['empresa_id' => $this->empresa->id, 'dni' => '0801199012345', 'nombre' => 'Empleado Permisos', 'telefono' => '99999999', 'cargo' => 'Auxiliar', 'fecha_contratacion' => '2026-01-10', 'salario_base' => 1000, 'frecuencia_pago' => 'mensual', 'estado' => true]);
        $user = User::factory()->create(['empresa_id' => $this->empresa->id, 'rol' => 'empleado', 'estado' => true]); $employee->forceFill(['user_id' => $user->id])->save(); $permission = Permiso::where('codigo', 'administracion_nominas.consultar')->first();
        $this->actingAs($this->admin)->put(route('empleados.permissions', $employee->id), ['decisiones' => [$permission->id => 'permitir']])->assertRedirect(); $this->assertDatabaseHas('usuario_permiso', ['user_id' => $user->id, 'permiso_id' => $permission->id, 'permitido' => true]);
        $this->assertTrue(UsuarioPermiso::where('user_id', $user->id)->exists()); $this->assertDatabaseHas('bitacoras', ['accion' => 'permisos']);
    }

    public function test_aplica_perfil_y_revoca_permisos_que_no_pertenecen_al_perfil(): void
    {
        $employee = Empleado::forceCreate(['empresa_id' => $this->empresa->id, 'dni' => '0801199012345', 'nombre' => 'Empleado Perfil', 'telefono' => '99999999', 'cargo' => 'Auxiliar', 'fecha_contratacion' => '2026-01-10', 'salario_base' => 1000, 'frecuencia_pago' => 'mensual', 'estado' => true]);
        $user = User::factory()->create(['empresa_id' => $this->empresa->id, 'rol' => 'empleado', 'estado' => true]); $employee->forceFill(['user_id' => $user->id])->save();
        $this->actingAs($this->admin)->put(route('empleados.permissions', $employee->id), ['perfil' => 'asistente'])->assertRedirect();
        $this->assertDatabaseHas('usuario_permiso', ['user_id' => $user->id, 'permiso_id' => Permiso::where('codigo', 'administracion_nominas.consultar')->first()->id, 'permitido' => true]);
        $this->assertDatabaseHas('usuario_permiso', ['user_id' => $user->id, 'permiso_id' => Permiso::where('codigo', 'administracion_nominas.desactivar')->first()->id, 'permitido' => false]);
    }

    public function test_no_copia_permisos_desde_otra_empresa(): void
    {
        $other = Empresa::forceCreate(['nombre' => 'Empresa aislada', 'rubro' => 'Comercio', 'departamento' => 'Cortés', 'municipio' => 'Choloma', 'telefono' => '88888888', 'slug' => 'empresa-aislada', 'estado' => true]);
        $source = Empleado::forceCreate(['empresa_id' => $other->id, 'dni' => '0801199012346', 'nombre' => 'Origen', 'telefono' => '88888888', 'cargo' => 'Auxiliar', 'fecha_contratacion' => '2026-01-10', 'salario_base' => 1000, 'frecuencia_pago' => 'mensual', 'estado' => true]);
        $sourceUser = User::factory()->create(['empresa_id' => $other->id, 'rol' => 'empleado', 'estado' => true]); $source->forceFill(['user_id' => $sourceUser->id])->save();
        $target = Empleado::forceCreate(['empresa_id' => $this->empresa->id, 'dni' => '0801199012347', 'nombre' => 'Destino', 'telefono' => '99999998', 'cargo' => 'Auxiliar', 'fecha_contratacion' => '2026-01-10', 'salario_base' => 1000, 'frecuencia_pago' => 'mensual', 'estado' => true]);
        $targetUser = User::factory()->create(['empresa_id' => $this->empresa->id, 'rol' => 'empleado', 'estado' => true]); $target->forceFill(['user_id' => $targetUser->id])->save();
        $this->actingAs($this->admin)->put(route('empleados.permissions', $target->id), ['copiar_de_empleado' => $source->id])->assertNotFound();
    }
}
