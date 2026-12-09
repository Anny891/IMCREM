<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\EmpresaModulo;
use App\Models\Modulo;
use App\Models\Permiso;
use App\Models\User;
use App\Models\UsuarioPermiso;
use App\Services\PermisoService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\TestCase;

class PermisoSecurityTest extends TestCase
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

    public function test_personalizaciones_auditadas_se_restauran_sin_duplicar(): void
    {
        [$empresa, $modulo] = $this->contexto();
        $empleado = $this->usuario($empresa, 'empleado');
        $permiso = $this->permiso($modulo, false, 'personalizable');
        $asignacion = UsuarioPermiso::forceCreate([
            'user_id' => $empleado->id,
            'permiso_id' => $permiso->id,
            'permitido' => true,
        ]);

        $this->assertSame($this->actor->id, $asignacion->created_by);
        $this->assertTrue(app(PermisoService::class)->tienePermiso($empleado, $permiso->codigo));

        $asignacion->delete();
        $this->assertFalse(app(PermisoService::class)->tienePermiso($empleado, $permiso->codigo));
        $asignacion->restore();
        $this->assertSame(1, UsuarioPermiso::withTrashed()
            ->where('user_id', $empleado->id)
            ->where('permiso_id', $permiso->id)
            ->count());

        try {
            UsuarioPermiso::forceCreate([
                'user_id' => $empleado->id,
                'permiso_id' => $permiso->id,
                'permitido' => false,
            ]);
            $this->fail('La restricción única no fue aplicada.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }
    }

    public function test_admin_y_estados_de_modulo_y_permiso(): void
    {
        [$empresa, $modulo] = $this->contexto();
        $admin = $this->usuario($empresa, 'admin');
        $permiso = $this->permiso($modulo, false, 'admin');
        $service = app(PermisoService::class);

        $this->assertTrue($service->tienePermiso($admin, $permiso->codigo));
        $empresaModulo = EmpresaModulo::where('empresa_id', $empresa->id)->firstOrFail();
        $empresaModulo->habilitado = false;
        $empresaModulo->save();
        $this->assertFalse($service->tienePermiso($admin, $permiso->codigo));

        $empresaModulo->habilitado = true;
        $empresaModulo->save();
        $permiso->estado = false;
        $permiso->save();
        $this->assertFalse($service->tienePermiso($admin, $permiso->codigo));
        $permiso->estado = true;
        $permiso->save();
        $modulo->delete();
        $this->assertFalse($service->tienePermiso($admin, $permiso->codigo));
    }

    public function test_roles_invalidos_y_superadministracion_no_se_elevan(): void
    {
        [$empresa, $modulo] = $this->contexto();
        $permiso = $this->permiso($modulo, false, 'operativo');
        $empleado = $this->usuario($empresa, 'empleado');
        $invalido = $this->usuario($empresa, 'rol_invalido');
        $admin = $this->usuario($empresa, 'admin');
        $superModulo = Modulo::forceCreate([
            'codigo' => 'superadministracion',
            'nombre' => 'Superadministración',
            'descripcion' => 'Plataforma',
            'estado' => true,
        ]);
        $superPermiso = $this->permiso($superModulo, false, 'plataforma');
        UsuarioPermiso::forceCreate([
            'user_id' => $empleado->id,
            'permiso_id' => $superPermiso->id,
            'permitido' => true,
        ]);
        $service = app(PermisoService::class);

        $this->assertFalse($service->tienePermiso($invalido, $permiso->codigo));
        $this->assertFalse($service->tienePermiso($empleado, $superPermiso->codigo));
        $this->assertFalse($service->tienePermiso($admin, $superPermiso->codigo));
        $this->assertFalse($service->tienePermiso($this->actor, $permiso->codigo));
        $this->assertFalse($service->tienePermiso($empleado, 'desconocido.codigo'));
    }

    public function test_usuario_y_empresa_inactivos_o_eliminados_deniegan(): void
    {
        [$empresa, $modulo] = $this->contexto();
        $empleado = $this->usuario($empresa, 'empleado');
        $permiso = $this->permiso($modulo, true, 'estado');
        $service = app(PermisoService::class);

        $empleado->estado = false;
        $empleado->save();
        $this->assertFalse($service->tienePermiso($empleado, $permiso->codigo));
        $empleado->estado = true;
        $empleado->save();
        $empleado->delete();
        $this->assertFalse($service->tienePermiso($empleado, $permiso->codigo));
        $empleado->restore();

        $empresa->estado = false;
        $empresa->save();
        $this->assertFalse($service->tienePermiso($empleado, $permiso->codigo));
        $empresa->estado = true;
        $empresa->save();
        $empresa->delete();
        $this->assertFalse($service->tienePermiso($empleado, $permiso->codigo));
    }

    private function contexto(): array
    {
        $suffix = Str::lower(Str::random(10));
        $empresa = Empresa::forceCreate([
            'nombre' => 'Empresa '.$suffix,
            'rubro' => 'Comercio',
            'departamento' => 'Cortés',
            'municipio' => 'Choloma',
            'telefono' => '999'.$suffix,
            'slug' => 'empresa-'.$suffix,
            'estado' => true,
        ]);
        $modulo = Modulo::forceCreate([
            'codigo' => 'modulo_'.$suffix,
            'nombre' => 'Módulo prueba',
            'descripcion' => 'Prueba',
            'estado' => true,
        ]);
        EmpresaModulo::forceCreate([
            'empresa_id' => $empresa->id,
            'modulo_id' => $modulo->id,
            'habilitado' => true,
        ]);

        return [$empresa, $modulo];
    }

    private function permiso(Modulo $modulo, bool $predeterminado, string $sufijo): Permiso
    {
        return Permiso::forceCreate([
            'modulo_id' => $modulo->id,
            'codigo' => $modulo->codigo.'.'.$sufijo,
            'nombre' => 'Permiso '.$sufijo,
            'predeterminado_empleado' => $predeterminado,
            'estado' => true,
        ]);
    }

    private function usuario(Empresa $empresa, string $rol): User
    {
        return User::factory()->create([
            'rol' => $rol,
            'empresa_id' => $empresa->id,
            'estado' => true,
        ]);
    }
}
