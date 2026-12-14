<?php

namespace Tests\Feature;

use App\Http\Requests\Cliente\StoreClienteRequest;
use App\Http\Requests\Cotizacion\StoreCotizacionRequest;
use App\Http\Requests\Empleado\StoreEmpleadoRequest;
use App\Http\Requests\Empresa\UpdateEmpresaRequest;
use App\Http\Requests\Inventario\StoreProveedorRequest;
use App\Http\Requests\Venta\StoreVentaRequest;
use App\Models\{Empresa, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class IdentifierValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Auth::setUser(User::factory()->create(['rol' => 'superadmin', 'estado' => true]));
        $company = Empresa::forceCreate(['nombre' => 'Empresa validaciones', 'rubro' => 'Comercio', 'departamento' => 'Cortes', 'municipio' => 'Choloma', 'telefono' => '99999999', 'slug' => 'empresa-validaciones', 'estado' => true]);
        $this->admin = User::factory()->create(['rol' => 'admin', 'empresa_id' => $company->id, 'estado' => true]);
        Auth::setUser($this->admin);
    }

    public function test_rechaza_letras_y_longitudes_incorrectas(): void
    {
        $cases = [
            [StoreClienteRequest::class, ['nombre' => 'Cliente', 'dni' => 'ABC', 'clasificacion' => 'regular'], 'dni'],
            [StoreClienteRequest::class, ['nombre' => 'Cliente', 'rtn' => '123', 'clasificacion' => 'regular'], 'rtn'],
            [StoreClienteRequest::class, ['nombre' => 'Cliente', 'telefono' => '12A45678', 'clasificacion' => 'regular'], 'telefono'],
            [StoreEmpleadoRequest::class, ['dni' => '123456789012', 'nombre' => 'Empleado', 'telefono' => '9999999', 'cargo' => 'Contador', 'fecha_contratacion' => '2026-01-01', 'salario_base' => 1000, 'frecuencia_pago' => 'mensual'], 'dni'],
            [StoreEmpleadoRequest::class, ['dni' => '0801199012345', 'nombre' => 'Empleado', 'telefono' => '9999ABCD', 'cargo' => 'Contador', 'fecha_contratacion' => '2026-01-01', 'salario_base' => 1000, 'frecuencia_pago' => 'mensual'], 'telefono'],
            [StoreProveedorRequest::class, ['nombre_comercial' => 'Proveedor', 'rtn' => str_repeat('1', 15), 'telefono' => '99999999'], 'rtn'],
            [StoreProveedorRequest::class, ['nombre_comercial' => 'Proveedor', 'telefono' => '9999999A'], 'telefono'],
            [UpdateEmpresaRequest::class, ['nombre' => 'Empresa', 'rubro' => 'Comercio', 'departamento' => 'Cortes', 'municipio' => 'Choloma', 'telefono' => '1234567', 'whatsapp' => '123456789'], 'telefono'],
            [StoreCotizacionRequest::class, $this->quotePayload(['telefono_cliente' => '1234567']), 'telefono_cliente'],
            [StoreVentaRequest::class, $this->salePayload(['rtn_cliente' => '1234567890123A']), 'rtn_cliente'],
        ];

        foreach ($cases as [$class, $payload, $field]) {
            $this->assertTrue($this->validator($class, $payload)->fails(), $class.' debe rechazar '.$field);
        }
    }

    public function test_identificadores_opcionales_vacios_y_datos_validos_se_aceptan(): void
    {
        $this->assertFalse($this->validator(StoreClienteRequest::class, ['nombre' => 'Cliente', 'dni' => null, 'rtn' => null, 'telefono' => null, 'clasificacion' => 'regular'])->fails());
        $this->assertFalse($this->validator(StoreProveedorRequest::class, ['nombre_comercial' => 'Proveedor', 'telefono' => '99999999'])->fails());
        $this->assertFalse($this->validator(UpdateEmpresaRequest::class, ['nombre' => 'Empresa', 'rubro' => 'Comercio', 'departamento' => 'Cortes', 'municipio' => 'Choloma', 'telefono' => '99999999', 'whatsapp' => null])->fails());
        $this->assertFalse($this->validator(StoreCotizacionRequest::class, $this->quotePayload(['telefono_cliente' => '99999999', 'rtn_cliente' => '08011990123456']))->fails());
        $this->assertFalse($this->validator(StoreVentaRequest::class, $this->salePayload(['telefono_cliente' => '99999999', 'rtn_cliente' => '08011990123456']))->fails());
    }

    private function validator(string $class, array $payload)
    {
        $request = $class::create('/', 'POST', $payload);
        $request->setUserResolver(fn () => $this->admin);
        return Validator::make($payload, $request->rules());
    }

    private function quotePayload(array $extra = []): array
    {
        return array_merge(['fecha_vencimiento' => '2026-12-20', 'detalles' => [['producto_id' => 1, 'cantidad' => 1]]], $extra);
    }

    private function salePayload(array $extra = []): array
    {
        return array_merge(['idempotency_key' => 'validacion-venta', 'metodo_pago' => 'transferencia', 'detalles' => [['producto_id' => 1, 'cantidad' => 1, 'precio_confirmado' => 10]]], $extra);
    }
}
