<?php

namespace App\Http\Requests\Empleado;

use Illuminate\Validation\Rule;
use App\Http\Requests\Concerns\SpanishIdentifierMessages;

trait ValidatesEmpleadoData
{
    use SpanishIdentifierMessages;
    protected function cargoOptions(): array
    {
        return ['Vendedor/Cajero', 'Encargado de inventario', 'Encargado de compras', 'Contador', 'Otro'];
    }

    protected function prepareForValidation(): void
    {
        $phone = trim((string) $this->input('telefono'));
        if (preg_match('/^[+\d\s-]+$/', $phone)) {
            $digits = preg_replace('/\D/', '', $phone);
            if (strlen($digits) === 8) { $phone = $digits; }
            if (strlen($digits) === 11 && str_starts_with($digits, '504')) { $phone = substr($digits, 3); }
        }
        $this->merge(['telefono' => $phone]);
    }

    protected function employeeRules(?int $employeeId = null): array
    {
        $company = $this->user()?->empresa_id;
        return [
            'dni' => ['required', 'digits:13', Rule::unique('empleados', 'dni')->where(fn ($q) => $q->where('empresa_id', $company)->whereNull('deleted_at'))->ignore($employeeId)],
            'nombre' => ['required', 'string', 'max:150'],
            'telefono' => ['required', 'regex:/^[23789]\d{7}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'cargo' => ['required', Rule::in($this->cargoOptions())],
            'cargo_otro' => ['required_if:cargo,Otro', 'nullable', 'string', 'max:100'],
            'fecha_contratacion' => ['required', 'date', 'before_or_equal:today'],
            'salario_base' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'frecuencia_pago' => ['required', Rule::in(['semanal', 'quincenal', 'mensual'])],
        ];
    }
}
