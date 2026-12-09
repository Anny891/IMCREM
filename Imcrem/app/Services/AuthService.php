<?php

namespace App\Services;

use App\Models\Empresa;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    private const ROLES_VALIDOS = ['superadmin', 'admin', 'empleado'];

    public function authenticate(string $username, string $password): ?User
    {
        $usuario = User::withTrashed()
            ->where('username', trim($username))
            ->first();

        if ($usuario === null || ! Hash::check($password, $usuario->password)) {
            return null;
        }

        return $this->puedeAutenticarse($usuario) ? $usuario : null;
    }

    public function puedeAutenticarse(User $usuario): bool
    {
        if (! $usuario->exists
            || $usuario->trashed()
            || ! (bool) $usuario->estado
            || ! in_array($usuario->rol, self::ROLES_VALIDOS, true)) {
            return false;
        }

        if ($usuario->rol === 'superadmin') {
            return $usuario->empresa_id === null;
        }

        $empresa = Empresa::withTrashed()->find($usuario->empresa_id);

        return $empresa !== null
            && ! $empresa->trashed()
            && (bool) $empresa->estado;
    }

    public function tokenExpirationMinutes(): int
    {
        return 120;
    }
}
