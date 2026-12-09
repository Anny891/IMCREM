<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\EmpresaModulo;
use App\Models\Modulo;
use App\Models\Permiso;
use App\Models\User;
use App\Models\UsuarioPermiso;
use App\Services\PermisoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\TestCase;

class PermisoServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actor = User::factory()->create([
            'rol' => 'superadmin',
            'estado' => true,
        ]);
        Auth::setUser($this->actor);
    }

    protected function tearDown(): void
    {
        Auth::forgetGuards();
        parent::tearDown();
    }

    public function test_empleado_recibe_permiso_predeterminado(): void
    {
        [$empresa, $modulo, $permiso] = $this->prepararPermiso(true);
        $empleado = $this->crearEmpleado($empresa);

        $this->assertTrue(
            app(PermisoService::class)->tienePermiso($empleado, $permiso->codigo)
        );
    }

    public function test_personalizacion_activa_puede_denegar_un_predeterminado(): void
    {
        [$empresa, $modulo, $permiso] = $this->prepararPermiso(true);
        $empleado = $this->crearEmpleado($empresa);

        UsuarioPermiso::forceCreate([
            'user_id' => $empleado->getKey(),
            'permiso_id' => $permiso->getKey(),
            'permitido' => false,
        ]);

        $this->assertFalse(
            app(PermisoService::class)->tienePermiso($empleado, $permiso->codigo)
        );
    }

    public function test_admin_solo_recibe_permisos_de_modulos_habilitados(): void
    {
        [$empresa, $modulo, $permiso] = $this->prepararPermiso(false, false);
        $admin = $this->crearEmpleado($empresa, 'admin');

        $service = app(PermisoService::class);
        $this->assertFalse($service->tienePermiso($admin, $permiso->codigo));

        $moduloEmpresa = EmpresaModulo::where('empresa_id', $empresa->getKey())
            ->where('modulo_id', $modulo->getKey())
            ->firstOrFail();
        $moduloEmpresa->habilitado = true;
        $moduloEmpresa->save();

        $this->assertTrue($service->tienePermiso($admin, $permiso->codigo));
    }

    public function test_deniega_usuario_inactivo_empresa_inactiva_y_permiso_desconocido(): void
    {
        [$empresa, $modulo, $permiso] = $this->prepararPermiso(true);
        $empleado = $this->crearEmpleado($empresa);
        $service = app(PermisoService::class);

        $empleado->estado = false;
        $empleado->save();
        $this->assertFalse($service->tienePermiso($empleado, $permiso->codigo));

        $empleado->estado = true;
        $empleado->save();
        $empresa->estado = false;
        $empresa->save();
        $this->assertFalse($service->tienePermiso($empleado, $permiso->codigo));

        $this->assertFalse($service->tienePermiso($empleado, 'permiso.inexistente'));
    }

    public function test_ignora_relaciones_cacheadas_del_mismo_usuario(): void
    {
        [$empresa, $modulo, $permiso] = $this->prepararPermiso(true);
        $empleado = $this->crearEmpleado($empresa);
        $service = app(PermisoService::class);

        $this->assertTrue($service->tienePermiso($empleado, $permiso->codigo));

        $empresa->estado = false;
        $empresa->save();
        $this->assertFalse($service->tienePermiso($empleado, $permiso->codigo));

        $empresa->estado = true;
        $empresa->save();
        $modulo->estado = false;
        $modulo->save();
        $this->assertFalse($service->tienePermiso($empleado, $permiso->codigo));

        $modulo->estado = true;
        $modulo->save();
        $permiso->estado = false;
        $permiso->save();
        $this->assertFalse($service->tienePermiso($empleado, $permiso->codigo));
    }

    private function prepararPermiso(bool $predeterminado, bool $habilitado = true): array
    {
        $empresa = Empresa::forceCreate([
            'nombre' => 'Empresa de prueba',
            'rubro' => 'Comercio',
            'departamento' => 'Cortés',
            'municipio' => 'Choloma',
            'telefono' => '99999999',
            'slug' => Str::lower(Str::random(12)),
            'estado' => true,
        ]);

        $modulo = Modulo::forceCreate([
            'codigo' => 'gestion_comercial',
            'nombre' => 'Gestión comercial',
            'descripcion' => 'Módulo de prueba',
            'estado' => true,
        ]);

        EmpresaModulo::forceCreate([
            'empresa_id' => $empresa->getKey(),
            'modulo_id' => $modulo->getKey(),
            'habilitado' => $habilitado,
        ]);

        $permiso = Permiso::forceCreate([
            'modulo_id' => $modulo->getKey(),
            'codigo' => 'gestion_comercial.consultar_prueba',
            'nombre' => 'Consultar prueba',
            'predeterminado_empleado' => $predeterminado,
            'estado' => true,
        ]);

        return [$empresa, $modulo, $permiso];
    }

    private function crearEmpleado(Empresa $empresa, string $rol = 'empleado'): User
    {
        return User::factory()->create([
            'rol' => $rol,
            'empresa_id' => $empresa->getKey(),
            'estado' => true,
        ]);
    }
}
