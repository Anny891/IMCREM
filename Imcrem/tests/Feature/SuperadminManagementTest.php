<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\EmpresaModulo;
use App\Models\Bitacora;
use App\Models\Modulo;
use App\Models\User;
use App\Services\ModuloService;
use App\Services\ProfileService;
use App\Services\UserService;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperadminManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $superadmin;
    private Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->superadmin = User::factory()->create(['rol' => 'superadmin', 'empresa_id' => null, 'password' => Hash::make('Superadmin123!')]);
        Auth::setUser($this->superadmin);
        $this->empresa = Empresa::forceCreate(['nombre' => 'Empresa activa', 'rubro' => 'Comercio', 'departamento' => 'Cortés', 'municipio' => 'Choloma', 'telefono' => '99999999', 'slug' => 'empresa-activa', 'estado' => true]);
        Auth::forgetGuards();
    }

    public function test_crea_admin_sin_permitir_rol_superadmin(): void
    {
        Auth::setUser($this->superadmin);
        $admin = app(UserService::class)->crearAdmin(['empresa_id' => $this->empresa->id, 'name' => 'Admin', 'username' => 'adminnuevo', 'email' => 'adminnuevo@example.com', 'password' => 'AdminSeguro123!'], $this->superadmin);
        $this->assertSame('admin', $admin->rol);
        $this->assertTrue(Hash::check('AdminSeguro123!', $admin->password));
        $this->assertDatabaseHas('bitacoras', ['modulo' => 'usuarios', 'accion' => 'crear']);
    }

    public function test_formulario_renderiza_incluye_empresa_y_el_admin_puede_iniciar_sesion(): void
    {
        $this->actingAs($this->superadmin)->get(route('usuarios.create', ['empresa_id' => $this->empresa->id]))
            ->assertOk()->assertSee('name="empresa_id"', false)->assertSee('name="password_confirmation"', false)->assertDontSee("@include('usuarios._form')", false);
        Auth::setUser($this->superadmin);
        $admin = app(UserService::class)->crearAdmin(['empresa_id' => $this->empresa->id, 'name' => 'Admin login', 'username' => 'adminlogin', 'email' => 'adminlogin@example.com', 'password' => 'AdminSeguro123!'], $this->superadmin);
        $authenticated = app(AuthService::class)->authenticate('adminlogin', 'AdminSeguro123!');
        $this->assertTrue($authenticated?->is($admin));
        $this->assertSame($this->empresa->id, $authenticated?->empresa_id);
        $this->assertSame('admin', $authenticated?->rol);
    }

    public function test_no_desactiva_al_ultimo_admin_de_empresa_activa_y_revoca_tokens(): void
    {
        Auth::setUser($this->superadmin);
        $admin = User::factory()->create(['rol' => 'admin', 'empresa_id' => $this->empresa->id, 'estado' => true]);
        $admin->createToken('test');
        $this->expectException(\LogicException::class);
        app(UserService::class)->cambiarEstado($admin, false, $this->superadmin);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_desactiva_modulo_global_sin_borrar_asignaciones(): void
    {
        Auth::setUser($this->superadmin);
        $modulo = Modulo::forceCreate(['codigo' => 'ventas', 'nombre' => 'Ventas', 'descripcion' => 'Ventas', 'estado' => true]);
        $pivot = EmpresaModulo::forceCreate(['empresa_id' => $this->empresa->id, 'modulo_id' => $modulo->id, 'habilitado' => true]);
        app(ModuloService::class)->cambiarEstado($modulo, false, $this->superadmin);
        $this->assertFalse((bool) $modulo->fresh()->estado);
        $this->assertDatabaseHas('empresa_modulo', ['id' => $pivot->id, 'habilitado' => 1]);
        $this->assertDatabaseHas('bitacoras', ['modulo' => 'modulos', 'accion' => 'desactivar']);
    }

    public function test_vistas_de_modulo_y_bitacora_renderizan_sin_exponer_datos(): void
    {
        Auth::setUser($this->superadmin);
        $modulo = Modulo::forceCreate(['codigo' => 'ventas', 'nombre' => 'Ventas', 'descripcion' => 'Operaciones', 'estado' => true]);
        $this->actingAs($this->superadmin)->get(route('modulos.show', $modulo))->assertOk()->assertSee('Información general')->assertSee('Permisos')->assertSee('Empresas asignadas');
        Bitacora::forceCreate(['empresa_id' => $this->empresa->id, 'user_id' => $this->superadmin->id, 'modulo' => 'usuarios', 'accion' => 'crear', 'entidad' => 'User', 'registro_id' => 1, 'descripcion' => 'Administrador creado']);
        $this->actingAs($this->superadmin)->get(route('bitacora.index'))->assertOk()->assertSee('Historial de plataforma')->assertSee('Administrador creado');
    }

    public function test_sidebar_se_filtra_por_rol_y_configuracion_permite_perfil_propio(): void
    {
        $superadmin = $this->actingAs($this->superadmin)->get(route('dashboard.superadmin'));
        $superadmin->assertSee('Empresas')->assertSee('Usuarios')->assertSee('Módulos')->assertSee('Bitácora')->assertSee('Configuración');
        $admin = User::factory()->create(['rol' => 'admin', 'empresa_id' => $this->empresa->id, 'estado' => true]);
        $adminView = $this->actingAs($admin)->get(route('dashboard.business'));
        $adminView->assertSee('Configuración')->assertDontSee('href="'.route('empresas.index').'"', false)->assertDontSee('href="'.route('usuarios.index').'"', false)->assertDontSee('href="'.route('modulos.index').'"', false)->assertDontSee('href="'.route('bitacora.index').'"', false);
        $this->assertSame(200, $this->actingAs($admin)->get(route('configuracion.index'))->status());
        $this->actingAs($admin)->get(route('empresas.index'))->assertForbidden();
        $empleado = User::factory()->create(['rol' => 'empleado', 'empresa_id' => $this->empresa->id, 'estado' => true]);
        $employeeView = $this->actingAs($empleado)->get(route('dashboard.operations'));
        $employeeView->assertSee('Configuración')->assertDontSee('href="'.route('empresas.index').'"', false)->assertDontSee('href="'.route('usuarios.index').'"', false);
        $this->actingAs($empleado)->get(route('modulos.index'))->assertForbidden();
    }

    public function test_actualiza_perfil_y_cambia_password_revocando_tokens(): void
    {
        Auth::setUser($this->superadmin);
        $this->superadmin->createToken('test');
        $service = app(ProfileService::class);
        $service->actualizar($this->superadmin, ['name' => 'Nombre actualizado', 'username' => $this->superadmin->username, 'email' => $this->superadmin->email]);
        $service->cambiarPassword($this->superadmin, 'NuevaClave123!');
        $this->assertSame('Nombre actualizado', $this->superadmin->fresh()->name);
        $this->assertTrue(Hash::check('NuevaClave123!', $this->superadmin->fresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseHas('bitacoras', ['modulo' => 'configuracion', 'accion' => 'cambiar_password']);
    }
}
