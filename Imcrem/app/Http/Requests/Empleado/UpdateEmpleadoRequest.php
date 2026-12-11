<?php

namespace App\Http\Requests\Empleado;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEmpleadoRequest extends FormRequest
{
    use ValidatesEmpleadoData;

    public function authorize(): bool { return $this->user()?->rol === 'admin'; }
    public function rules(): array { $employee = $this->route('empleado'); return $this->employeeRules(is_object($employee) ? $employee->id : (int) $employee); }
}
