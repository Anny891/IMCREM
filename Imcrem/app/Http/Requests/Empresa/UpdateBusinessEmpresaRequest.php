<?php

namespace App\Http\Requests\Empresa;

use Illuminate\Validation\Rules\Dimensions;

class UpdateBusinessEmpresaRequest extends \Illuminate\Foundation\Http\FormRequest
{
    use ValidatesEmpresaData;

    public function authorize(): bool
    {
        return $this->user()?->rol === 'admin' && $this->user()?->empresa_id !== null;
    }

    public function rules(): array
    {
        return array_merge($this->companyRules(), [
            'logo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', new Dimensions(['max_width' => 2400, 'max_height' => 2400])],
            'logo_remove' => ['nullable', 'boolean'],
            'control_caja' => ['nullable', 'boolean'],
        ]);
    }
}
