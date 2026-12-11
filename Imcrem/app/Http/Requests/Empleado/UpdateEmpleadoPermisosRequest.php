<?php

namespace App\Http\Requests\Empleado;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEmpleadoPermisosRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->rol === 'admin'; }
    public function rules(): array { return ['permisos' => ['nullable', 'array'], 'permisos.*' => ['integer'], 'decisiones' => ['nullable', 'array'], 'decisiones.*' => ['required', 'in:permitir,denegar,default']]; }
}
