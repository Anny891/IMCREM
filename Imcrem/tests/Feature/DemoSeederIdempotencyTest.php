<?php

namespace Tests\Feature;

use App\Models\{Empresa,Producto,User};
use Database\Seeders\{ModuloSeeder,PermisoSeeder};
use Database\Seeders\Demo\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoSeederIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $super=User::forceCreate(['name'=>'Super demo test','username'=>'super_demo_test','email'=>'super-demo@example.com','password'=>Hash::make('TestPass.2026'),'rol'=>'superadmin','estado'=>true]);
        Auth::setUser($super); app(ModuloSeeder::class)->run(); app(PermisoSeeder::class)->run(); putenv('IMCREM_DEMO_PASSWORD=DemoPass.2026');
    }

    protected function tearDown(): void
    { putenv('IMCREM_DEMO_PASSWORD'); Auth::forgetGuards(); parent::tearDown(); }

    public function test_dos_ejecuciones_conservan_cantidades_existencias_y_datos(): void
    {
        app(DemoSeeder::class)->run();
        $first=$this->snapshot();
        app(DemoSeeder::class)->run();
        $second=$this->snapshot();
        $this->assertSame($first,$second);
        $this->assertSame(2,Empresa::whereIn('slug',['demo-dulceria-vida','demo-papeleria-mundo-creativo'])->count());
        $this->assertSame(60,Producto::whereHas('empresa',fn($q)=>$q->whereIn('slug',['demo-dulceria-vida','demo-papeleria-mundo-creativo']))->count());
        $this->assertSame(60,Producto::whereNotNull('imagen')->count());
        $this->assertFileExists(public_path('img/demo/productos/dulceria-dulces.svg'));
        $this->assertFileExists(storage_path('app/public/img/demo/productos/papeleria-cuadernos.svg'));
    }

    private function snapshot(): array
    {
        $tables=['empresas','users','empleados','categorias','productos','presentaciones_productos','proveedores','clientes','compras','ventas','cotizaciones','nominas','gastos','cajas','movimientos_inventario','movimientos_caja'];
        $counts=[]; foreach($tables as $table)$counts[$table]=\DB::table($table)->count();
        $stock=Producto::orderBy('id')->get(['id','stock_actual','costo_promedio'])->map(fn($p)=>[$p->id,(string)$p->stock_actual,(string)$p->costo_promedio])->all();
        return [$counts,$stock];
    }
}
