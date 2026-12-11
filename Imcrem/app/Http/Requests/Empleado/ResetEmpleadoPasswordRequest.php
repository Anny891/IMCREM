<?php

namespace App\Http\Requests\Empleado;

use Illuminate\Foundation\Http\FormRequest;

class ResetEmpleadoPasswordRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->rol === 'admin'; }
    public function rules(): array { return ['password' => ['required', 'string', 'min:12', 'confirmed']]; }
}
