<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdminRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->rol === 'superadmin'; }
    public function rules(): array { return ['empresa_id' => ['required', 'integer', Rule::exists('empresas', 'id')->where(fn ($q) => $q->where('estado', true)->whereNull('deleted_at'))], 'name' => ['required', 'string', 'max:150'], 'username' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')], 'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')], 'password' => ['required', 'string', 'min:12', 'confirmed']]; }
}
