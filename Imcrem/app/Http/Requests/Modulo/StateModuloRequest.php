<?php

namespace App\Http\Requests\Modulo;

use Illuminate\Foundation\Http\FormRequest;

class StateModuloRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->rol === 'superadmin'; }
    public function rules(): array { return ['estado' => ['required', 'boolean']]; }
}
