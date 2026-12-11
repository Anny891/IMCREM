<?php

namespace App\Http\Requests\Empresa;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEmpresaRequest extends FormRequest
{
    use ValidatesEmpresaData;
    public function authorize(): bool { return $this->user()?->rol === 'superadmin'; }

    public function rules(): array
    {
        return $this->companyRules();
    }
}
