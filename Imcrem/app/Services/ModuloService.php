<?php

namespace App\Services;

use App\Models\Bitacora;
use App\Models\Modulo;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;

class ModuloService
{
    public function actualizar(Modulo $modulo, array $data, User $actor): Modulo { return DB::transaction(function () use ($modulo, $data, $actor): Modulo { $before = $modulo->only(['nombre', 'descripcion']); $modulo->forceFill($data); $modulo->save(); $this->log($actor, $modulo, 'actualizar', 'Información visible del módulo actualizada.', $before, $modulo->only(['nombre', 'descripcion'])); return $modulo->fresh(); }); }
    public function cambiarEstado(Modulo $modulo, bool $estado, User $actor): Modulo { if ($modulo->codigo === 'superadministracion' && ! $estado) { throw new LogicException('El módulo de superadministración no puede desactivarse.'); } return DB::transaction(function () use ($modulo, $estado, $actor): Modulo { $modulo->estado = $estado; $modulo->save(); $affected = $modulo->empresaModulos()->whereNull('deleted_at')->where('habilitado', true)->count(); $this->log($actor, $modulo, $estado ? 'activar' : 'desactivar', ($estado ? 'Módulo global activado.' : 'Módulo global desactivado.').' Empresas afectadas: '.$affected.'.', null, ['estado' => $estado, 'empresas_afectadas' => $affected]); return $modulo->fresh(); }); }
    private function log(User $actor, Modulo $modulo, string $action, string $description, ?array $before = null, ?array $after = null): void { $log = new Bitacora; $log->forceFill(['user_id' => $actor->id, 'modulo' => 'modulos', 'accion' => $action, 'entidad' => 'Modulo', 'registro_id' => $modulo->id, 'descripcion' => $description, 'datos_anteriores' => $before, 'datos_nuevos' => $after]); $log->save(); }
}
