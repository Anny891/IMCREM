<?php

namespace App\Http\Requests\Empresa;

use App\Support\EmpresaRubros;
use App\Support\HondurasCatalog;
use Illuminate\Validation\Rule;
use App\Http\Requests\Concerns\SpanishIdentifierMessages;

trait ValidatesEmpresaData
{
    use SpanishIdentifierMessages;
    protected function prepareForValidation(): void
    {
        $data = [];
        foreach (['telefono', 'whatsapp'] as $field) { if ($this->has($field)) { $value = trim((string) $this->input($field)); if (preg_match('/^[+\d\s-]+$/', $value)) { $digits = preg_replace('/\D/', '', $value); if (strlen($digits) === 8) { $value = $digits; } if (strlen($digits) === 11 && str_starts_with($digits, '504')) { $value = substr($digits, 3); } } $data[$field] = $value; } }
        $this->merge($data);
    }

    public function companyRules(): array
    {
        return ['nombre' => ['required', 'string', 'max:150'], 'razon_social' => ['nullable', 'string', 'max:150'], 'rtn' => ['nullable', 'string', 'max:14', 'regex:/^\d{14}$/'], 'rubro' => ['required', Rule::in(EmpresaRubros::all())], 'rubro_otro' => ['nullable', 'required_if:rubro,Otro', 'string', 'max:100'], 'departamento' => ['required', 'string', 'max:100'], 'municipio' => ['required', 'string', 'max:100'], 'direccion' => ['nullable', 'string', 'max:255'], 'telefono' => ['required', 'string', 'regex:/^\d{8}$/'], 'whatsapp' => ['nullable', 'string', 'regex:/^\d{8}$/'], 'email' => ['nullable', 'email', 'max:150']];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void { if (! HondurasCatalog::contiene($this->input('departamento'), $this->input('municipio'))) { $validator->errors()->add('municipio', 'Selecciona un municipio perteneciente al departamento elegido.'); } });
    }
}
