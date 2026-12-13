<?php

namespace App\Services;

use App\Models\Bitacora;
use App\Models\Empleado;
use App\Models\Empresa;
use App\Models\Permiso;
use App\Models\User;
use App\Models\UsuarioPermiso;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use LogicException;

class EmpleadoService
{
    public function crear(array $data, User $actor): Empleado
    {
        return DB::transaction(function () use ($data, $actor): Empleado {
            $employee = new Empleado;
            $employee->forceFill($this->employeeData($data) + ['empresa_id' => $actor->empresa_id, 'estado' => true]);
            $employee->save();
            if ((bool) ($data['crear_cuenta'] ?? false)) { $this->crearCuentaInterna($employee, $data, $actor); }
            $this->log($actor, $employee, 'crear', 'Empleado creado.');
            return $employee->fresh(['usuario']);
        });
    }

    public function actualizar(Empleado $employee, array $data, User $actor): Empleado
    {
        $before = $employee->only(array_keys($this->employeeData($data)));
        return DB::transaction(function () use ($employee, $data, $actor, $before): Empleado {
            $employee->forceFill($this->employeeData($data)); $employee->save();
            $this->log($actor, $employee, 'actualizar', 'Datos del empleado actualizados.', $before, $employee->only(array_keys($before)));
            return $employee->fresh(['usuario']);
        });
    }

    public function cambiarEstado(Empleado $employee, bool $state, User $actor): Empleado
    {
        return DB::transaction(function () use ($employee, $state, $actor): Empleado {
            $employee->forceFill(['estado' => $state]); $employee->save();
            if (! $state && $employee->user_id) { $user = $employee->usuario()->withTrashed()->first(); $user?->forceFill(['estado' => false])->save(); if ($user) { $this->revocar($user); } }
            $this->log($actor, $employee, $state ? 'activar' : 'desactivar', $state ? 'Empleado activado; su cuenta conserva su estado.' : 'Empleado desactivado y acceso revocado.');
            return $employee->fresh(['usuario']);
        });
    }

    public function eliminar(Empleado $employee, User $actor): string
    {
        return DB::transaction(function () use ($employee, $actor): string {
            if ($employee->detalleNominas()->withTrashed()->exists()) { $this->cambiarEstado($employee, false, $actor); return 'desactivado'; }
            if ($employee->usuario) { $employee->usuario->forceFill(['estado' => false])->save(); $this->revocar($employee->usuario); }
            $employee->delete(); $this->log($actor, $employee, 'eliminar', 'Empleado enviado a la papelera.'); return 'eliminado';
        });
    }

    public function restaurar(Empleado $employee, User $actor): Empleado
    {
        return DB::transaction(function () use ($employee, $actor): Empleado { $employee->restore(); $employee->forceFill(['estado' => false])->saveQuietly(); $this->log($actor, $employee, 'restaurar', 'Empleado restaurado como inactivo.'); return $employee->fresh(['usuario']); });
    }

    public function crearCuenta(Empleado $employee, array $data, User $actor): User
    {
        return DB::transaction(function () use ($employee, $data, $actor): User {
            if ($employee->user_id || $employee->usuario()->withTrashed()->exists()) { throw new LogicException('Este empleado ya tiene una cuenta asociada.'); }
            return $this->crearCuentaInterna($employee, $data, $actor);
        });
    }

    public function cambiarCuentaEstado(Empleado $employee, bool $state, User $actor): User
    {
        return DB::transaction(function () use ($employee, $state, $actor): User {
            $user = $employee->usuario()->withTrashed()->firstOrFail();
            if ($state && ! $employee->estado) { throw new LogicException('Activa primero al empleado para habilitar su cuenta.'); }
            $user->forceFill(['estado' => $state])->save(); if (! $state) { $this->revocar($user); }
            $this->log($actor, $employee, $state ? 'activar_cuenta' : 'desactivar_cuenta', $state ? 'Cuenta de acceso activada.' : 'Cuenta de acceso desactivada.'); return $user->fresh();
        });
    }

    public function restablecerPassword(Empleado $employee, string $password, User $actor): void
    {
        DB::transaction(function () use ($employee, $password, $actor): void { $user = $employee->usuario()->withTrashed()->firstOrFail(); $user->forceFill(['password' => Hash::make($password)])->save(); $this->revocar($user); $this->log($actor, $employee, 'restablecer_password', 'Contraseña de acceso restablecida.'); });
    }

    public function actualizarPermisos(Empleado $employee, array $decisions, User $actor): void
    {
        DB::transaction(function () use ($employee, $decisions, $actor): void {
            $user = $employee->usuario()->firstOrFail(); $allowed = $this->allowedPermissions($actor); $before = $this->effectiveDecisions($user, $allowed, $employee);
            foreach ($decisions as $permissionId => $decision) { if (! $allowed->has((int) $permissionId)) { throw new LogicException('El permiso seleccionado no está habilitado para esta empresa.'); } $this->saveDecision($user, $allowed[(int) $permissionId], $decision, $actor); }
            $this->log($actor, $employee, 'permisos', 'Permisos personalizados actualizados.', $before, $this->effectiveDecisions($user, $allowed, $employee));
        });
    }

    private function saveDecision(User $user, Permiso $permission, string $decision, User $actor): void
    {
        $custom = UsuarioPermiso::withTrashed()->where('user_id', $user->id)->where('permiso_id', $permission->id)->first();
        if ($decision === 'default') { if ($custom && ! $custom->trashed()) { $custom->delete(); } return; }
        if ($custom?->trashed()) { $custom->restore(); }
        $custom ??= new UsuarioPermiso(['user_id' => $user->id, 'permiso_id' => $permission->id]);
        $custom->forceFill(['permitido' => $decision === 'permitir', 'updated_by' => $actor->id]); $custom->save();
    }

    private function crearCuentaInterna(Empleado $employee, array $data, User $actor): User
    {
        $user = new User; $user->forceFill(['empresa_id' => $actor->empresa_id, 'name' => $employee->nombre, 'username' => $data['username'], 'email' => $data['email'] ?: $employee->email, 'password' => Hash::make($data['password']), 'rol' => 'empleado', 'estado' => true, 'created_by' => $actor->id]); $user->save();
        $employee->forceFill(['user_id' => $user->id]); $employee->save(); $this->log($actor, $employee, 'crear_cuenta', 'Cuenta de empleado creada.'); return $user;
    }

    public function perfiles(): array { return config('employee_access.profiles', []); }
    public function decisionesDePerfil(string $profile, User $actor): array { $allowed = $this->allowedPermissions($actor); $selected = collect($this->perfiles()[$profile]['permissions'] ?? []); return $allowed->mapWithKeys(fn (Permiso $permission) => [$permission->id => $selected->contains($permission->codigo) ? 'permitir' : 'denegar'])->all(); }
    public function decisionesDeEmpleado(Empleado $source, User $actor): array { if ($source->empresa_id !== $actor->empresa_id || ! $source->user_id) throw new LogicException('El empleado de origen no es válido.'); return $this->effectiveDecisions($source->usuario()->firstOrFail(), $this->allowedPermissions($actor)); }
    public function aplicarPerfil(Empleado $employee, string $profile, User $actor): void { if (! array_key_exists($profile, $this->perfiles())) throw new LogicException('El perfil seleccionado no es válido.'); $this->actualizarPermisos($employee, $this->decisionesDePerfil($profile, $actor), $actor); }
    public function detectarPerfil(Empleado $employee, User $actor): string { if (! $employee->user_id) return 'personalizado'; $allowed = $this->allowedPermissions($actor); $current = $this->effectiveDecisions($employee->usuario()->firstOrFail(), $allowed); foreach (array_keys($this->perfiles()) as $profile) if ($profile !== 'personalizado' && $current === $this->decisionesDePerfil($profile, $actor)) return $profile; return 'personalizado'; }
    private function allowedPermissions(User $actor) { $ids = Empresa::find($actor->empresa_id)?->modulos()->where('habilitado', true)->pluck('modulos.id') ?? collect(); return Permiso::with('modulo')->whereIn('modulo_id', $ids)->where('estado', true)->whereHas('modulo', fn ($q) => $q->where('codigo', '!=', 'superadministracion'))->get()->keyBy('id'); }
    private function effectiveDecisions(User $user, $allowed, ?Empleado $employee = null): array { $custom = $user->usuarioPermisos()->get()->keyBy('permiso_id'); $employee ??= $user->empleado; $defaults = collect($this->perfiles())->first(fn (array $profile): bool => ($profile['cargo'] ?? null) === $employee?->cargo)['permissions'] ?? []; return $allowed->mapWithKeys(fn (Permiso $permission) => [$permission->id => $custom->has($permission->id) ? (($custom[$permission->id]->permitido ?? false) ? 'permitir' : 'denegar') : (in_array($permission->codigo, $defaults, true) ? 'permitir' : 'denegar')])->all(); }
    private function employeeData(array $data): array { $data = array_intersect_key($data, array_flip(['dni', 'nombre', 'telefono', 'email', 'direccion', 'cargo', 'cargo_otro', 'fecha_contratacion', 'salario_base', 'frecuencia_pago'])); if (($data['cargo'] ?? null) === 'Otro') { $data['cargo'] = trim((string) ($data['cargo_otro'] ?? '')); } unset($data['cargo_otro']); return $data; }
    private function revocar(User $user): void { PersonalAccessToken::where('tokenable_type', User::class)->where('tokenable_id', $user->id)->delete(); if (config('session.driver') === 'database' && DB::getSchemaBuilder()->hasTable('sessions')) { DB::table('sessions')->where('user_id', $user->id)->delete(); } }
    private function log(User $actor, Empleado $employee, string $action, string $description, ?array $before = null, ?array $after = null): void { (new Bitacora)->forceFill(['empresa_id' => $employee->empresa_id, 'user_id' => $actor->id, 'modulo' => 'administracion_nominas', 'accion' => $action, 'entidad' => 'Empleado', 'registro_id' => $employee->id, 'descripcion' => $description, 'datos_anteriores' => $before, 'datos_nuevos' => $after])->save(); }
}
