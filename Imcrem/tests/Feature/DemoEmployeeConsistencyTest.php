<?php

namespace Tests\Feature;

use App\Models\{Empleado,Empresa,User};
use App\Services\PermisoService;
use Database\Seeders\{ModuloSeeder,PermisoSeeder};
use Database\Seeders\Demo\{DemoEmployeeConsistencySeeder,DemoSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoEmployeeConsistencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $super = User::forceCreate(['name' => 'Super demo', 'username' => 'super_demo', 'email' => 'super-demo@example.com', 'password' => Hash::make('TestPass.2026'), 'rol' => 'superadmin', 'estado' => true]);
        Auth::setUser($super);
        app(ModuloSeeder::class)->run();
        app(PermisoSeeder::class)->run();
        putenv('IMCREM_DEMO_PASSWORD=DemoPass.2026');
    }

    protected function tearDown(): void
    { putenv('IMCREM_DEMO_PASSWORD'); Auth::forgetGuards(); parent::tearDown(); }

    public function test_cada_empleado_demo_tiene_su_cuenta_y_perfil_correctos(): void
    {
        app(DemoSeeder::class)->run();
        $expected = [['Ana López', 'Vendedor/Cajero'], ['Bruno Martínez', 'Encargado de inventario'], ['Carla Reyes', 'Encargado de compras'], ['Diego Flores', 'Contador'], ['Elena Cruz', 'Otro']];
        foreach (['dulceria', 'papeleria'] as $base) {
            $company = Empresa::where('slug', 'demo-'.($base === 'dulceria' ? 'dulceria-vida' : 'papeleria-mundo-creativo'))->firstOrFail();
            foreach ($expected as $i => [$name, $cargo]) {
                $employee = Empleado::where('empresa_id', $company->id)->where('nombre', $name)->firstOrFail();
                $this->assertNotNull($employee->user_id);
                $this->assertSame('demo_'.$base.'-'.($i + 1), $employee->usuario->username);
                $this->assertSame($name, $employee->usuario->name);
                $this->assertSame($company->id, $employee->usuario->empresa_id);
                $this->assertSame($cargo, $employee->cargo);
            }
        }
        $service = app(PermisoService::class);
        $this->assertTrue($service->tienePermiso(User::where('username', 'demo_dulceria-4')->firstOrFail(), 'gestion_financiera.consultar_ganancias'));
        $this->assertFalse($service->tienePermiso(User::where('username', 'demo_dulceria-3')->firstOrFail(), 'ventas_caja_cotizaciones.consultar_ventas'));
        $this->assertFalse($service->tienePermiso(User::where('username', 'demo_dulceria-5')->firstOrFail(), 'compras_inventario.consultar_productos_existencias'));
    }

    public function test_repara_la_asignacion_legacy_sin_duplicar_cuentas_y_es_idempotente(): void
    {
        app(DemoSeeder::class)->run();
        $company = Empresa::where('slug', 'demo-dulceria-vida')->firstOrFail();
        $employees = Empleado::where('empresa_id', $company->id)->orderBy('id')->get();
        $legacy = User::where('username', 'admin_dulceria')->firstOrFail();
        $employeeUsers = User::whereIn('username', ['demo_dulceria-1', 'demo_dulceria-2', 'demo_dulceria-3', 'demo_dulceria-4'])->orderBy('username')->get();
        $employees->each(fn ($employee) => $employee->forceFill(['user_id' => null])->saveQuietly());
        foreach ($employees as $i => $employee) $employee->forceFill(['user_id' => ($i === 0 ? $legacy : $employeeUsers[$i - 1])->id])->saveQuietly();
        app(DemoEmployeeConsistencySeeder::class)->run();
        $first = Empleado::where('empresa_id', $company->id)->orderBy('id')->pluck('user_id')->all();
        app(DemoEmployeeConsistencySeeder::class)->run();
        $this->assertSame($first, Empleado::where('empresa_id', $company->id)->orderBy('id')->pluck('user_id')->all());
        $this->assertSame(12, User::whereIn('rol', ['admin', 'empleado'])->count());
        $this->assertSame('demo_dulceria-4', Empleado::where('nombre', 'Diego Flores')->where('empresa_id', $company->id)->firstOrFail()->usuario->username);
    }

    public function test_web_muestra_403_y_api_conserva_json_para_empleado(): void
    {
        app(DemoSeeder::class)->run();
        $employee = User::where('username', 'demo_dulceria-1')->firstOrFail();
        $this->actingAs($employee)->get('/empleados')->assertForbidden()->assertSee('Acceso restringido');
        $this->actingAs($employee, 'sanctum')->getJson('/api/empleados')->assertForbidden()->assertJsonPath('message', 'No tienes autorización para esta área.');
    }
}
