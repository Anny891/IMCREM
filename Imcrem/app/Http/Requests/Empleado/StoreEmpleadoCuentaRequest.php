<?php

namespace App\Http\Requests\Empleado;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEmpleadoCuentaRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->rol === 'admin'; }
    public function rules(): array { return ['username' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')], 'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')], 'password' => ['required', 'string', 'min:12', 'confirmed']]; }
}
