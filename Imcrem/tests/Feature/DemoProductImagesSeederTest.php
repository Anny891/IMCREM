<?php

namespace Tests\Feature;

use App\Models\{Producto,User};
use Database\Seeders\Demo\{DemoProductImagesSeeder,DemoSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoProductImagesSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $super=User::forceCreate(['name'=>'Super imágenes test','username'=>'super_images_test','email'=>'super-images@example.com','password'=>Hash::make('TestPass.2026'),'rol'=>'superadmin','estado'=>true]);
        Auth::setUser($super); app(\Database\Seeders\ModuloSeeder::class)->run(); app(\Database\Seeders\PermisoSeeder::class)->run(); putenv('IMCREM_DEMO_PASSWORD=DemoPass.2026'); app(DemoSeeder::class)->run();
    }

    protected function tearDown(): void
    { putenv('IMCREM_DEMO_PASSWORD'); Auth::forgetGuards(); parent::tearDown(); }

    public function test_completa_solo_imagenes_faltantes_y_es_idempotente(): void
    {
        $missing=Producto::where('codigo','DV-001')->firstOrFail(); $missing->forceFill(['imagen'=>null])->saveQuietly();
        $existing=Producto::where('codigo','PM-002')->firstOrFail(); $existing->forceFill(['imagen'=>'productos/existente.svg'])->saveQuietly();
        app(DemoProductImagesSeeder::class)->run();
        $afterFirst=$this->snapshot();
        $this->assertSame('productos/existente.svg',Producto::whereKey($existing->id)->value('imagen'));
        $this->assertSame('img/demo/productos/dulceria-dulces.svg',Producto::whereKey($missing->id)->value('imagen'));
        app(DemoProductImagesSeeder::class)->run();
        $this->assertSame($afterFirst,$this->snapshot());
        $this->assertFileExists(public_path('storage/img/demo/productos/dulceria-dulces.svg'));
    }

    private function snapshot(): array
    { return Producto::whereIn('empresa_id',[1,2])->orderBy('id')->get(['id','imagen','precio_venta','stock_actual','costo_promedio'])->map(fn($p)=>$p->toArray())->all(); }
}
