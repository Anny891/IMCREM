<?php

namespace App\Services;

use App\Models\Bitacora;
use App\Models\Empresa;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use LogicException;

class UserService
{
    public function crearAdmin(array $data, User $actor): User
    {
        return DB::transaction(function () use ($data, $actor): User { $user = new User; $user->forceFill(['empresa_id' => $data['empresa_id'], 'name' => $data['name'], 'username' => $data['username'], 'email' => $data['email'], 'password' => Hash::make($data['password']), 'rol' => 'admin', 'estado' => true, 'created_by' => $actor->id]); $user->save(); $this->log($actor, $user, 'crear', 'Administrador empresarial creado.'); return $user->load('empresa'); });
    }

    public function actualizar(User $user, array $data, User $actor): User
    {
        $before = $user->only(['name', 'username', 'email']); return DB::transaction(function () use ($user, $data, $actor, $before): User { $user->forceFill($data + ['updated_by' => $actor->id]); $user->save(); $this->log($actor, $user, 'actualizar', 'Perfil del administrador actualizado.', $before, $user->only(array_keys($before))); return $user->fresh('empresa'); });
    }

    public function cambiarEstado(User $user, bool $estado, User $actor): User
    {
        if ($user->rol !== 'admin') { throw new LogicException('Solo se pueden gestionar administradores empresariales desde esta sección.'); }
        return DB::transaction(function () use ($user, $estado, $actor): User { $companyId = $user->empresa_id; if (! $estado && $user->estado) { $active = User::query()->where('empresa_id', $companyId)->where('rol', 'admin')->where('estado', true)->where('id', '!=', $user->id)->lockForUpdate()->count(); if ($active < 1) { throw new LogicException('No puedes desactivar al último administrador activo de una empresa activa.'); } } $user->forceFill(['estado' => $estado, 'updated_by' => $actor->id]); $user->save(); if (! $estado) { $this->revocarAcceso($user); } $this->log($actor, $user, $estado ? 'activar' : 'desactivar', $estado ? 'Administrador activado.' : 'Administrador desactivado.'); return $user->fresh('empresa'); });
    }

    public function resetPassword(User $user, string $password, User $actor): void
    {
        if ($user->rol !== 'admin') { throw new LogicException('Solo se pueden restablecer contraseñas de administradores empresariales.'); }
        DB::transaction(function () use ($user, $password, $actor): void { $user->forceFill(['password' => Hash::make($password), 'updated_by' => $actor->id]); $user->save(); $this->revocarAcceso($user); $this->log($actor, $user, 'restablecer_password', 'Contraseña del administrador restablecida.'); });
    }

    public function eliminar(User $user, User $actor): void
    {
        if ($user->rol !== 'admin' || $user->estado) { throw new LogicException('Solo se pueden enviar a papelera administradores inactivos.'); }
        DB::transaction(function () use ($user, $actor): void { $user->deleted_by = $actor->id; $user->saveQuietly(); $user->delete(); $this->revocarAcceso($user); $this->log($actor, $user, 'eliminar', 'Administrador enviado a la papelera.'); });
    }

    public function restaurar(User $user, User $actor): User
    {
        return DB::transaction(function () use ($user, $actor): User { $user->restore(); $user->forceFill(['estado' => false, 'updated_by' => $actor->id]); $user->saveQuietly(); $this->log($actor, $user, 'restaurar', 'Administrador restaurado como inactivo.'); return $user->fresh('empresa'); });
    }

    public function revocarAcceso(User $user): void { PersonalAccessToken::where('tokenable_type', User::class)->where('tokenable_id', $user->id)->delete(); if (config('session.driver') === 'database' && DB::getSchemaBuilder()->hasTable(config('session.table', 'sessions'))) { DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete(); } }
    private function log(User $actor, User $target, string $action, string $description, ?array $before = null, ?array $after = null): void { $log = new Bitacora; $log->forceFill(['empresa_id' => $target->empresa_id, 'user_id' => $actor->id, 'modulo' => 'usuarios', 'accion' => $action, 'entidad' => 'User', 'registro_id' => $target->id, 'descripcion' => $description, 'datos_anteriores' => $before, 'datos_nuevos' => $after]); $log->save(); }
}
