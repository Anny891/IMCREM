<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\EmpresaModulo;
use App\Models\Modulo;
use App\Models\Permiso;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BusinessPanelTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;
    private User $admin;
    private User $empleado;

    protected function setUp(): void
    {
        parent::setUp();
        $superadmin = User::factory()->create(['rol' => 'superadmin', 'empresa_id' => null]);
        Auth::setUser($superadmin);
        $this->empresa = Empresa::forceCreate(['nombre' => 'Empresa panel', 'rubro' => 'Comercio', 'departamento' => 'Cortés', 'municipio' => 'Choloma', 'telefono' => '99999999', 'slug' => 'empresa-panel', 'estado' => true]);
        $modulo = Modulo::forceCreate(['codigo' => 'gestion_comercial', 'nombre' => 'Gestión comercial', 'descripcion' => 'Comercial', 'estado' => true]);
        EmpresaModulo::forceCreate(['empresa_id' => $this->empresa->id, 'modulo_id' => $modulo->id, 'habilitado' => true]);
        Permiso::forceCreate(['modulo_id' => $modulo->id, 'codigo' => 'gestion_comercial.consultar_clientes', 'nombre' => 'Consultar clientes', 'estado' => true, 'predeterminado_empleado' => false]);
        Auth::forgetGuards();
        $this->admin = User::factory()->create(['rol' => 'admin', 'empresa_id' => $this->empresa->id, 'estado' => true, 'password' => Hash::make('AdminSeguro123!')]);
        $this->empleado = User::factory()->create(['rol' => 'empleado', 'empresa_id' => $this->empresa->id, 'estado' => true]);
    }

    public function test_admin_ve_dashboard_empresa_y_actualiza_logo_sin_exponer_empresa_id(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin)->get(route('dashboard.business'))->assertOk()->assertSee('Empresa panel')->assertSee('Datos reales');
        $logo = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $payload = ['empresa_id' => 999999, 'nombre' => 'Empresa panel actualizada', 'rubro' => 'Comercio', 'departamento' => 'Cortés', 'municipio' => 'Choloma', 'telefono' => '99999999', 'logo' => UploadedFile::fake()->createWithContent('logo.png', $logo)];
        $this->actingAs($this->admin)->put(route('empresa.configuracion.update'), $payload)->assertRedirect();
        $this->assertDatabaseHas('empresas', ['id' => $this->empresa->id, 'nombre' => 'Empresa panel actualizada']);
        $this->assertSame($this->empresa->id, $this->admin->fresh()->empresa_id);
        $this->assertDatabaseHas('bitacoras', ['modulo' => 'configuracion', 'accion' => 'logo_actualizado']);
    }

    public function test_empleado_tiene_perfil_propio_pero_no_configuracion_empresarial(): void
    {
        $this->actingAs($this->empleado)->get(route('dashboard.operations'))->assertOk()->assertSee('Panel operativo')->assertSee('Mi perfil');
        $this->actingAs($this->empleado)->get(route('empresa.configuracion'))->assertForbidden();
        $this->actingAs($this->empleado)->get(route('configuracion.index'))->assertOk();
        $this->actingAs($this->empleado)->get(route('dashboard.superadmin'))->assertForbidden();
    }

    public function test_api_dashboard_y_configuracion_usan_solo_la_empresa_autenticada(): void
    {
        $token = $this->admin->createToken('business-test')->plainTextToken;
        $this->withToken($token)->getJson('/api/empresa/dashboard')->assertOk()->assertJsonPath('data.empresa.id', $this->empresa->id);
        $this->withToken($token)->getJson('/api/empresa/configuracion')->assertOk()->assertJsonPath('data.id', $this->empresa->id);
        $this->withToken($token)->postJson('/api/empresa/configuracion', ['empresa_id' => 999999, 'nombre' => 'Empresa API', 'rubro' => 'Comercio', 'departamento' => 'Cortés', 'municipio' => 'Choloma', 'telefono' => '99999999'])->assertOk();
        $this->assertDatabaseHas('empresas', ['id' => $this->empresa->id, 'nombre' => 'Empresa API']);
    }
}
