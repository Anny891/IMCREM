<?php

namespace Tests\Feature;

use App\Models\{DetalleNomina, Empleado, Empresa, EmpresaModulo, Modulo, Nomina, Permiso, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class NominaCoverageTest extends TestCase
{
    use RefreshDatabase;
    private Empresa $empresa;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $super = User::factory()->create(['rol' => 'superadmin', 'estado' => true]);
        Auth::setUser($super);
        $this->empresa = Empresa::forceCreate(['nombre' => 'Empresa formulario', 'rubro' => 'Comercio', 'departamento' => 'Cortés', 'municipio' => 'Choloma', 'telefono' => '99999999', 'slug' => 'empresa-formulario', 'estado' => true]);
        $module = Modulo::forceCreate(['codigo' => 'administracion_nominas', 'nombre' => 'Nóminas', 'descripcion' => 'Nóminas', 'estado' => true]);
        EmpresaModulo::forceCreate(['empresa_id' => $this->empresa->id, 'modulo_id' => $module->id, 'habilitado' => true]);
        Permiso::forceCreate(['modulo_id' => $module->id, 'codigo' => 'administracion_nominas.consultar_nominas', 'nombre' => 'Consultar nóminas', 'descripcion' => 'Consultar nóminas', 'estado' => true, 'predeterminado_empleado' => false]);
        Permiso::forceCreate(['modulo_id' => $module->id, 'codigo' => 'administracion_nominas.procesar_nominas', 'nombre' => 'Procesar nóminas', 'descripcion' => 'Procesar nóminas', 'estado' => true, 'predeterminado_empleado' => false]);
        Auth::forgetGuards();
        $this->admin = User::factory()->create(['rol' => 'admin', 'empresa_id' => $this->empresa->id, 'estado' => true]);
        Auth::setUser($this->admin);
    }

    private function employee(string $name, string $frequency = 'mensual'): Empleado
    {
        return Empleado::forceCreate(['empresa_id' => $this->empresa->id, 'dni' => fake()->unique()->numerify('080119#########'), 'nombre' => $name, 'telefono' => '99999999', 'cargo' => 'Contador', 'fecha_contratacion' => '2026-01-01', 'salario_base' => 1000, 'frecuencia_pago' => $frequency, 'estado' => true]);
    }

    private function payroll(Empleado $employee, string $state, Carbon $start, Carbon $end): void
    {
        $nomina = Nomina::forceCreate(['empresa_id' => $this->empresa->id, 'user_id' => $this->admin->id, 'numero_nomina' => 'N-FORM-'.$employee->id.'-'.$state.'-'.$start->format('Ym'), 'periodo_inicio' => $start, 'periodo_fin' => $end, 'total_salarios' => 1000, 'total_pagar' => 1000, 'estado' => $state, 'created_by' => $this->admin->id]);
        DetalleNomina::forceCreate(['nomina_id' => $nomina->id, 'empleado_id' => $employee->id, 'salario_periodo' => 1000, 'total_neto' => 1000, 'created_by' => $this->admin->id]);
    }

    public function test_formulario_entrega_periodos_reales_y_no_muestra_control_en_index(): void
    {
        $now = Carbon::now('America/Tegucigalpa');
        $start = $now->copy()->startOfMonth();
        $end = $now->copy()->endOfMonth();
        $missing = $this->employee('Sin nómina');
        $pending = $this->employee('Pendiente');
        $paid = $this->employee('Pagada');
        $annulled = $this->employee('Anulada');
        $this->payroll($pending, 'pendiente', $start, $end);
        $this->payroll($paid, 'pagada', $start, $end);
        $this->payroll($annulled, 'anulada', $start, $end);

        $this->actingAs($this->admin)->get(route('nominas.index'))->assertOk()->assertDontSee('Control de pagos por empleado');
        $response = $this->actingAs($this->admin)->get(route('nominas.create'));
        $response->assertOk()->assertSee('Sin nómina')->assertSee('data-payroll-periods', false)->assertSee('pendiente', false)->assertSee('pagada', false)->assertSee('anulada', false);
        $this->assertDatabaseHas('empleados', ['id' => $missing->id, 'estado' => true]);
    }

    public function test_empleados_quincenales_se_entregan_con_su_frecuencia(): void
    {
        $employee = $this->employee('Dulce Ramírez', 'quincenal');
        $response = $this->actingAs($this->admin)->get(route('nominas.create'));
        $response->assertOk()->assertSee('Dulce Ramírez')->assertSee('data-frequency-value="quincenal"', false);
        $this->assertDatabaseHas('empleados', ['id' => $employee->id, 'frecuencia_pago' => 'quincenal']);
    }

    public function test_periodo_semanal_lunes_a_domingo_se_genera_correctamente(): void
    {
        $employee = $this->employee('Vendedor semanal', 'semanal');
        $response = $this->actingAs($this->admin)->post(route('nominas.store'), [
            'frecuencia_pago' => 'semanal',
            'periodo_inicio' => '2026-12-14',
            'periodo_fin' => '2026-12-20',
            'empleados' => [$employee->id],
        ]);

        $response->assertRedirect();
        $this->assertTrue(Nomina::whereDate('periodo_inicio', '2026-12-14')->whereDate('periodo_fin', '2026-12-20')->where('estado', 'pendiente')->exists());
        $this->assertDatabaseHas('detalle_nominas', ['empleado_id' => $employee->id]);
    }
}
