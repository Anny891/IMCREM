<?php

namespace App\Http\Requests\Modulo;

use Illuminate\Foundation\Http\FormRequest;

class UpdateModuloRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->rol === 'superadmin'; }
    public function rules(): array { return ['nombre' => ['required', 'string', 'max:100'], 'descripcion' => ['required', 'string', 'max:1000']]; }
}
