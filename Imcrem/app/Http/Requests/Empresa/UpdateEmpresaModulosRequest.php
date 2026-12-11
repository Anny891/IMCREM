<?php

namespace App\Http\Requests\Empresa;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmpresaModulosRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->rol === 'superadmin'; }

    public function rules(): array
    {
        return ['modulos' => ['nullable', 'array', 'distinct'], 'modulos.*' => ['integer', Rule::exists('modulos', 'id')->where(fn ($q) => $q->where('estado', true)->whereNull('deleted_at')->where('codigo', '!=', 'superadministracion'))]];
    }
}
