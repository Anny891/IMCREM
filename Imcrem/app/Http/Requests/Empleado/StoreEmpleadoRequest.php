<?php

namespace App\Http\Requests\Empleado;

use Illuminate\Foundation\Http\FormRequest;

class StoreEmpleadoRequest extends FormRequest
{
    use ValidatesEmpleadoData;

    public function authorize(): bool { return $this->user()?->rol === 'admin'; }
    public function rules(): array
    {
        return array_merge($this->employeeRules(), [
            'crear_cuenta' => ['nullable', 'boolean'],
            'username' => ['required_if:crear_cuenta,1', 'nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username'],
            'password' => ['required_if:crear_cuenta,1', 'nullable', 'string', 'min:12', 'confirmed'],
            'email' => ['required_if:crear_cuenta,1', 'nullable', 'email', 'max:150', 'unique:users,email'],
        ]);
    }
}
