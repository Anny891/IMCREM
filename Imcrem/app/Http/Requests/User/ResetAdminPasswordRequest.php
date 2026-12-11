<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class ResetAdminPasswordRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->rol === 'superadmin'; }
    public function rules(): array { return ['superadmin_password' => ['required', 'string'], 'password' => ['required', 'string', 'min:12', 'confirmed']]; }
}
