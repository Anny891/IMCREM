<?php

namespace App\Services;

use App\Models\Empresa;
use App\Models\EmpresaModulo;
use App\Models\Permiso;
use App\Models\User;
use App\Models\UsuarioPermiso;

class PermisoService
{
    private const ROLES_VALIDOS = ['superadmin', 'admin', 'empleado'];

    public function tienePermiso(User $usuario, string $codigo): bool
    {
        $usuarioActual = User::withTrashed()->find($usuario->getKey());

        if (! $this->usuarioActivo($usuarioActual)) {
            return false;
        }

        $permiso = Permiso::withTrashed()
            ->with(['modulo' => static fn ($query) => $query->withTrashed()])
            ->where('codigo', $codigo)
            ->first();

        if (! $this->permisoActivo($permiso)) {
            return false;
        }

        if ($usuarioActual->rol === 'superadmin') {
            return $permiso->modulo->codigo === 'superadministracion';
        }

        $empresa = Empresa::withTrashed()->find($usuarioActual->empresa_id);

        if (! $this->empresaActiva($empresa)) {
            return false;
        }

        if ($permiso->modulo->codigo === 'superadministracion') {
            return false;
        }

        if (! EmpresaModulo::query()
            ->whereNull('deleted_at')
            ->where('empresa_id', $empresa->getKey())
            ->where('modulo_id', $permiso->modulo_id)
            ->where('habilitado', true)
            ->exists()) {
            return false;
        }

        if ($usuarioActual->rol === 'admin') {
            return true;
        }

        return $this->permisoDeEmpleado($usuarioActual, $permiso);
    }

    private function usuarioActivo(?User $usuario): bool
    {
        return $usuario->exists
            && ! $usuario->trashed()
            && (bool) $usuario->estado
            && in_array($usuario->rol, self::ROLES_VALIDOS, true);
    }

    private function permisoActivo(?Permiso $permiso): bool
    {
        return $permiso !== null
            && ! $permiso->trashed()
            && (bool) $permiso->estado
            && $permiso->modulo !== null
            && ! $permiso->modulo->trashed()
            && (bool) $permiso->modulo->estado;
    }

    private function empresaActiva(?Empresa $empresa): bool
    {
        return $empresa !== null
            && ! $empresa->trashed()
            && (bool) $empresa->estado;
    }

    private function permisoDeEmpleado(User $usuario, Permiso $permiso): bool
    {
        $personalizacion = UsuarioPermiso::query()
            ->whereNull('deleted_at')
            ->where('user_id', $usuario->getKey())
            ->where('permiso_id', $permiso->getKey())
            ->first();

        return $personalizacion === null
            ? (bool) $permiso->predeterminado_empleado
            : (bool) $personalizacion->permitido;
    }
}
