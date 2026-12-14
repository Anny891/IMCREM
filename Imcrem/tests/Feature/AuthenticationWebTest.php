<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthenticationWebTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;
    private User $superadmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->superadmin = $this->usuario('superadmin', null);
        Auth::setUser($this->superadmin);
        $this->empresa = Empresa::forceCreate([
            'nombre' => 'Empresa web '.Str::lower(Str::random(8)),
            'rubro' => 'Comercio',
            'departamento' => 'Cortés',
            'municipio' => 'Choloma',
            'telefono' => '99999999',
            'slug' => 'empresa-web-'.Str::lower(Str::random(8)),
            'estado' => true,
        ]);
        Auth::forgetGuards();
    }

    protected function tearDown(): void
    {
        Auth::forgetGuards();
        parent::tearDown();
    }

    public function test_guest_sees_login_and_dashboard_requires_authentication(): void
    {
        $this->get(route('login'))->assertOk()->assertSeeText('Acceso seguro a tu crecimiento');
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_login_redirige_segun_el_rol(): void
    {
        $this->post(route('login.store'), $this->credenciales($this->superadmin))
            ->assertRedirect(route('dashboard.superadmin'));

        $this->post(route('logout'))->assertRedirect(route('login'));
        $admin = $this->usuario('admin', $this->empresa->id);
        $this->post(route('login.store'), $this->credenciales($admin))
            ->assertRedirect(route('dashboard.business'));

        $this->post(route('logout'));
        $empleado = $this->usuario('empleado', $this->empresa->id);
        $response = $this->post(route('login.store'), $this->credenciales($empleado));
        $response->assertRedirect(route('dashboard.operations'));
        $this->assertAuthenticatedAs($empleado);
    }

    public function test_login_rechaza_credenciales_y_configuraciones_invalidas(): void
    {
        $this->post(route('login.store'), [
            'username' => 'no-existe',
            'password' => 'incorrecta',
        ])->assertSessionHasErrors('username');

        $inactivo = $this->usuario('empleado', $this->empresa->id, false);
        $this->post(route('login.store'), $this->credenciales($inactivo))
            ->assertSessionHasErrors('username');

        $sinEmpresa = $this->usuario('admin', null);
        $this->post(route('login.store'), $this->credenciales($sinEmpresa))
            ->assertSessionHasErrors('username');

        $invalido = $this->usuario('visitante', $this->empresa->id);
        $this->post(route('login.store'), $this->credenciales($invalido))
            ->assertSessionHasErrors('username');
    }

    public function test_logout_es_post_invalida_sesion_y_rutas_de_rol(): void
    {
        $empleado = $this->usuario('empleado', $this->empresa->id);
        $this->actingAs($empleado)->get(route('dashboard.superadmin'))->assertForbidden();
        $this->actingAs($empleado)->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_cuenta_y_empresa_desactivadas_se_revisan_en_solicitudes_siguientes(): void
    {
        $empleado = $this->usuario('empleado', $this->empresa->id);
        $this->actingAs($empleado)->get(route('dashboard'))->assertRedirect(route('dashboard.operations'));

        $empleado->estado = false;
        $empleado->save();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $empleado->estado = true;
        $empleado->save();
        Auth::login($empleado);

        $this->empresa->estado = false;
        $this->empresa->save();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_login_web_aplica_seis_intentos_por_minuto(): void
    {
        $username = 'limite_web_'.Str::lower(Str::random(8));

        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->post(route('login.store'), [
                'username' => $username,
                'password' => 'incorrecta',
            ])->assertSessionHasErrors('username');
        }

        $this->post(route('login.store'), [
            'username' => $username,
            'password' => 'incorrecta',
        ])->assertStatus(429);
    }

    private function usuario(string $rol, ?int $empresaId, bool $estado = true): User
    {
        return User::factory()->create([
            'name' => 'Usuario '.$rol,
            'rol' => $rol,
            'empresa_id' => $empresaId,
            'estado' => $estado,
            'password' => Hash::make('ClaveSegura123!'),
        ]);
    }

    private function credenciales(User $usuario): array
    {
        return [
            'username' => $usuario->username,
            'password' => 'ClaveSegura123!',
        ];
    }
}
