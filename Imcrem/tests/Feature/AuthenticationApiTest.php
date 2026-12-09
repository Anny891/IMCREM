<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AuthenticationApiTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;
    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $actor = User::factory()->create([
            'rol' => 'superadmin',
            'empresa_id' => null,
            'estado' => true,
        ]);
        Auth::setUser($actor);
        $this->empresa = Empresa::forceCreate([
            'nombre' => 'Empresa API '.Str::lower(Str::random(8)),
            'rubro' => 'Comercio',
            'departamento' => 'Cortés',
            'municipio' => 'Choloma',
            'telefono' => '98888888',
            'slug' => 'empresa-api-'.Str::lower(Str::random(8)),
            'estado' => true,
        ]);
        $this->usuario = User::factory()->create([
            'rol' => 'admin',
            'empresa_id' => $this->empresa->id,
            'estado' => true,
            'password' => Hash::make('ClaveSegura123!'),
        ]);
        Auth::forgetGuards();
    }

    protected function tearDown(): void
    {
        Auth::forgetGuards();
        parent::tearDown();
    }

    public function test_login_api_devuelve_token_y_datos_seguros(): void
    {
        $response = $this->postJson('/api/login', $this->credenciales());

        $response->assertOk()
            ->assertJsonStructure(['token_type', 'access_token', 'expires_in', 'user' => ['id', 'username', 'rol', 'empresa']])
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('expires_in', 7200)
            ->assertJsonMissing(['password', 'remember_token']);
    }

    public function test_me_requiere_bearer_y_logout_revoca_solo_el_token_actual(): void
    {
        $token = $this->token();
        $this->getJson('/api/me')->assertUnauthorized();
        $this->withHeader('Authorization', 'Bearer token-invalido')->getJson('/api/me')->assertUnauthorized();
        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('data.username', $this->usuario->username);
        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertNull(PersonalAccessToken::findToken($token));
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_token_expirado_cuenta_inactiva_y_empresa_inactiva_deniegan(): void
    {
        $token = $this->token();
        $personal = PersonalAccessToken::findToken($token);
        $personal->expires_at = now()->subMinute();
        $personal->save();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();

        $token = $this->token();
        $this->usuario->estado = false;
        $this->usuario->save();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();

        $this->usuario->estado = true;
        $this->usuario->save();
        $this->empresa->estado = false;
        $this->empresa->save();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_login_api_valida_entrada_y_aplica_throttling(): void
    {
        $this->postJson('/api/login', ['username' => '', 'password' => ''])->assertUnprocessable();
        $username = 'limite_'.Str::lower(Str::random(8));
        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->postJson('/api/login', ['username' => $username, 'password' => 'incorrecta'])
                ->assertUnprocessable();
        }
        $this->postJson('/api/login', ['username' => $username, 'password' => 'incorrecta'])
            ->assertStatus(429);
    }

    public function test_api_protegida_aplica_sesenta_solicitudes_por_minuto(): void
    {
        $token = $this->token();

        for ($attempt = 0; $attempt < 60; $attempt++) {
            $this->withToken($token)->getJson('/api/me')->assertOk();
        }

        $this->withToken($token)->getJson('/api/me')->assertStatus(429);
    }

    private function token(): string
    {
        return (string) $this->postJson('/api/login', $this->credenciales())
            ->json('access_token');
    }

    private function credenciales(): array
    {
        return [
            'username' => $this->usuario->username,
            'password' => 'ClaveSegura123!',
        ];
    }
}
