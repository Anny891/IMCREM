<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAdminRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->rol === 'superadmin'; }
    public function rules(): array { $user = $this->route('usuario'); $id = is_object($user) ? $user->id : $user; return ['name' => ['required', 'string', 'max:150'], 'username' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($id)], 'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($id)]]; }
}
