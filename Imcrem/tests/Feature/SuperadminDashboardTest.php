<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Modulo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class SuperadminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $superadmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->superadmin = User::factory()->create([
            'name' => 'Superadministrador de prueba',
            'rol' => 'superadmin',
            'empresa_id' => null,
            'password' => Hash::make('ClaveSegura123!'),
        ]);
        Auth::setUser($this->superadmin);
    }

    protected function tearDown(): void
    {
        Auth::forgetGuards();
        parent::tearDown();
    }

    public function test_dashboard_usa_indicadores_reales_y_excluye_eliminadas(): void
    {
        $activa = $this->empresa('Empresa visible', true);
        $this->empresa('Empresa inactiva', false);
        $eliminada = $this->empresa('Empresa eliminada', true);
        $eliminada->delete();

        Modulo::forceCreate([
            'codigo' => 'modulo-activo-'.Str::lower(Str::random(5)),
            'nombre' => 'Módulo activo',
            'descripcion' => 'Módulo para prueba del dashboard',
            'estado' => true,
        ]);
        Modulo::forceCreate([
            'codigo' => 'modulo-inactivo-'.Str::lower(Str::random(5)),
            'nombre' => 'Módulo inactivo',
            'descripcion' => 'Módulo inactivo',
            'estado' => false,
        ]);
        User::factory()->create(['empresa_id' => $activa->id, 'rol' => 'empleado']);

        $response = $this->actingAs($this->superadmin)->get(route('dashboard.superadmin'));

        $response->assertOk()
            ->assertSee('¡Hola, Superadministrador!')
            ->assertSee('Empresa visible')
            ->assertDontSee('Empresa eliminada');
        $response->assertViewHas('indicadores.empresas_total', 2);
        $response->assertViewHas('indicadores.empresas_activas', 1);
        $response->assertViewHas('indicadores.empresas_inactivas', 1);
        $response->assertViewHas('indicadores.usuarios_total', 2);
        $response->assertViewHas('indicadores.modulos_activos', 1);
    }

    public function test_solo_superadmin_puede_consultar_el_dashboard(): void
    {
        $empresa = $this->empresa('Empresa protegida', true);
        $admin = User::factory()->create(['empresa_id' => $empresa->id, 'rol' => 'admin']);

        Auth::forgetGuards();
        $this->get(route('dashboard.superadmin'))->assertRedirect(route('login'));
        $this->actingAs($admin)->get(route('dashboard.superadmin'))->assertForbidden();
    }

    private function empresa(string $nombre, bool $estado): Empresa
    {
        return Empresa::forceCreate([
            'nombre' => $nombre,
            'rubro' => 'Comercio',
            'departamento' => 'Cortés',
            'municipio' => 'Choloma',
            'telefono' => '99999999',
            'slug' => Str::slug($nombre).'-'.Str::lower(Str::random(5)),
            'estado' => $estado,
        ]);
    }
}
