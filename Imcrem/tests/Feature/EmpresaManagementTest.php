<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Modulo;
use App\Models\User;
use App\Support\HondurasCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class EmpresaManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $superadmin;
    private Modulo $comercial;

    protected function setUp(): void
    {
        parent::setUp();
        $this->superadmin = User::factory()->create(['rol' => 'superadmin', 'empresa_id' => null]);
        Auth::setUser($this->superadmin);
        $this->comercial = Modulo::forceCreate(['codigo' => 'gestion_comercial', 'nombre' => 'Gestión comercial', 'descripcion' => 'Comercial', 'estado' => true]);
        Modulo::forceCreate(['codigo' => 'superadministracion', 'nombre' => 'Superadministración', 'descripcion' => 'Plataforma', 'estado' => true]);
        Auth::forgetGuards();
    }

    public function test_registra_empresa_administrador_hash_y_modulo_en_una_operacion(): void
    {
        $response = $this->actingAs($this->superadmin)->post(route('empresas.store'), $this->payload());
        $empresa = Empresa::first();
        $admin = User::where('rol', 'admin')->first();
        $response->assertRedirect(route('empresas.index'));
        $this->assertNotNull($empresa);
        $this->assertSame($empresa->id, $admin->empresa_id);
        $this->assertTrue(Hash::check('ClaveInicialSegura123!', $admin->password));
        $this->assertTrue($empresa->modulos()->whereKey($this->comercial->id)->exists());
        $this->assertDatabaseHas('bitacoras', ['entidad' => 'Empresa', 'accion' => 'crear']);
    }

    public function test_catalogo_tiene_18_departamentos_y_298_municipios(): void
    {
        $catalogo = HondurasCatalog::data();
        $this->assertCount(18, $catalogo);
        $this->assertSame(298, array_sum(array_map(fn ($item) => count($item['municipios']), $catalogo)));
        $this->assertContains('Choloma', $catalogo['cortes']['municipios']);
    }

    public function test_rechaza_municipio_de_otro_departamento_y_normaliza_telefono(): void
    {
        $payload = $this->payload(['departamento' => 'Cortés', 'municipio' => 'La Ceiba']);
        $this->actingAs($this->superadmin)->post(route('empresas.store'), $payload)->assertSessionHasErrors('municipio');
        $this->assertDatabaseCount('empresas', 0);
        $payload = $this->payload(['rubro' => 'Otro', 'rubro_otro' => 'Reparación de celulares', 'telefono' => '+504 9999-9999', 'whatsapp' => '+50499999999', 'admin_username' => 'admincel', 'admin_email' => 'cel@example.com']);
        $this->actingAs($this->superadmin)->post(route('empresas.store'), $payload)->assertRedirect();
        $this->assertDatabaseHas('empresas', ['rubro' => 'Reparación de celulares', 'telefono' => '99999999', 'whatsapp' => '99999999']);
    }

    public function test_valida_rtn_password_y_excluye_superadministracion(): void
    {
        $payload = $this->payload(['rtn' => '123', 'admin_password' => 'corta', 'admin_password_confirmation' => 'corta', 'modulos' => [$this->comercial->id, 2]]);
        $this->actingAs($this->superadmin)->post(route('empresas.store'), $payload)->assertSessionHasErrors(['rtn', 'admin_password', 'modulos.1']);
        $this->assertDatabaseCount('empresas', 0);
    }

    public function test_desactivar_revoca_tokens_y_eliminar_requiere_empresa_inactiva(): void
    {
        $this->actingAs($this->superadmin)->post(route('empresas.store'), $this->payload());
        $empresa = Empresa::first(); $admin = User::where('rol', 'admin')->first(); $admin->createToken('test');
        $this->actingAs($this->superadmin)->patch(route('empresas.state', $empresa), ['estado' => 0])->assertRedirect();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->actingAs($this->superadmin)->delete(route('empresas.destroy', $empresa))->assertRedirect(route('empresas.index'));
        $this->assertSoftDeleted('empresas', ['id' => $empresa->id]);
        $this->assertSame(false, (bool) $empresa->fresh()->estado);
    }

    public function test_admin_no_puede_acceder_a_la_gestion(): void
    {
        Auth::setUser($this->superadmin);
        $empresa = Empresa::forceCreate(['nombre' => 'Negocio', 'rubro' => 'Comercio', 'departamento' => 'Cortés', 'municipio' => 'Choloma', 'telefono' => '99999999', 'slug' => 'negocio', 'estado' => true]);
        Auth::forgetGuards();
        $admin = User::factory()->create(['rol' => 'admin', 'empresa_id' => $empresa->id]);
        $this->actingAs($admin)->get(route('empresas.index'))->assertForbidden();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge(['nombre' => 'Empresa de prueba', 'razon_social' => 'Empresa de prueba S.A.', 'rtn' => '08011999123456', 'rubro' => 'Comercio', 'departamento' => 'Cortés', 'municipio' => 'Choloma', 'direccion' => 'Barrio central', 'telefono' => '99999999', 'whatsapp' => '99999999', 'email' => 'empresa@example.com', 'admin_name' => 'Admin de prueba', 'admin_username' => 'adminprueba', 'admin_email' => 'admin@example.com', 'admin_password' => 'ClaveInicialSegura123!', 'admin_password_confirmation' => 'ClaveInicialSegura123!', 'modulos' => [$this->comercial->id]], $overrides);
    }
}
