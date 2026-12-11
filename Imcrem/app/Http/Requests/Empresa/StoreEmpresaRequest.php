<?php

namespace App\Http\Requests\Empresa;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Http\Requests\Empresa\ValidatesEmpresaData;

class StoreEmpresaRequest extends FormRequest
{
    use ValidatesEmpresaData;
    public function authorize(): bool { return $this->user()?->rol === 'superadmin'; }

    public function rules(): array
    {
        return array_merge($this->companyRules(), [
            'admin_name' => ['required', 'string', 'max:150'],
            'admin_username' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')],
            'admin_email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'admin_password' => ['required', 'string', 'min:12', 'confirmed'],
            'modulos' => ['nullable', 'array', 'distinct'],
            'modulos.*' => ['integer', Rule::exists('modulos', 'id')->where(fn ($q) => $q->where('estado', true)->whereNull('deleted_at')->where('codigo', '!=', 'superadministracion'))],
        ]);
    }

}
