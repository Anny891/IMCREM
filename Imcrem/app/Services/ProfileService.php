<?php

namespace App\Services;

use App\Models\Bitacora;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class ProfileService
{
    public function actualizar(User $user, array $data): User { return DB::transaction(function () use ($user, $data): User { $before = $user->only(['name', 'username', 'email']); $user->forceFill($data + ['updated_by' => $user->id]); $user->save(); $this->log($user, 'actualizar', 'Perfil propio actualizado.', $before, $user->only(array_keys($before))); return $user->fresh(); }); }
    public function cambiarPassword(User $user, string $password, ?string $sessionId = null): void { DB::transaction(function () use ($user, $password, $sessionId): void { $user->forceFill(['password' => Hash::make($password), 'updated_by' => $user->id]); $user->save(); PersonalAccessToken::where('tokenable_type', User::class)->where('tokenable_id', $user->id)->delete(); if (config('session.driver') === 'database' && DB::getSchemaBuilder()->hasTable(config('session.table', 'sessions'))) { $query = DB::table(config('session.table', 'sessions'))->where('user_id', $user->id); if ($sessionId) { $query->where('id', '!=', $sessionId); } $query->delete(); } $this->log($user, 'cambiar_password', 'Contraseña propia actualizada; sesiones anteriores revocadas.'); }); }
    private function log(User $user, string $action, string $description, ?array $before = null, ?array $after = null): void { $log = new Bitacora; $log->forceFill(['empresa_id' => $user->empresa_id, 'user_id' => $user->id, 'modulo' => 'configuracion', 'accion' => $action, 'entidad' => 'User', 'registro_id' => $user->id, 'descripcion' => $description, 'datos_anteriores' => $before, 'datos_nuevos' => $after]); $log->save(); }
}
