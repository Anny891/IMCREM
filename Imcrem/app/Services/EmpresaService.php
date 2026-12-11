<?php

namespace App\Services;

use App\Models\Bitacora;
use App\Models\Empresa;
use App\Models\EmpresaModulo;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use LogicException;

class EmpresaService
{
    public function registrar(array $data, User $actor): Empresa
    {
        return DB::transaction(function () use ($data, $actor): Empresa {
            $empresa = new Empresa;
            $empresa->forceFill($this->companyData($data) + ['slug' => $this->uniqueSlug($data['nombre']), 'estado' => true, 'catalogo_activo' => false, 'control_caja' => false]);
            $empresa->save();

            $admin = new User;
            $admin->forceFill(['name' => $data['admin_name'], 'username' => $data['admin_username'], 'email' => $data['admin_email'], 'password' => Hash::make($data['admin_password']), 'rol' => 'admin', 'empresa_id' => $empresa->id, 'estado' => true, 'created_by' => $actor->id, 'updated_by' => null, 'deleted_by' => null]);
            $admin->save();
            $this->actualizarModulos($empresa, $data['modulos'] ?? [], $actor);
            $this->log($actor, $empresa, 'crear', 'Empresa registrada con su administrador inicial y módulos habilitados.', null, ['empresa_id' => $empresa->id]);
            return $empresa->load(['usuarios', 'modulos']);
        });
    }

    public function actualizar(Empresa $empresa, array $data, User $actor): Empresa
    {
        $before = $empresa->only(['nombre', 'razon_social', 'rtn', 'rubro', 'departamento', 'municipio', 'direccion', 'telefono', 'whatsapp', 'email']);
        return DB::transaction(function () use ($empresa, $data, $actor, $before): Empresa {
            $empresa->fill($this->companyData($data));
            $empresa->save();
            $this->log($actor, $empresa, 'actualizar', 'Datos generales actualizados.', $before, $empresa->only(array_keys($before)));
            return $empresa->fresh(['usuarios', 'modulos']);
        });
    }

    public function actualizarModulos(Empresa $empresa, array $ids, User $actor): void
    {
        DB::transaction(function () use ($empresa, $ids, $actor): void {
            $ids = array_values(array_unique(array_map('intval', $ids)));
            $actuales = EmpresaModulo::withTrashed()->where('empresa_id', $empresa->id)->get()->keyBy('modulo_id');
            foreach ($actuales as $pivot) {
                $selected = in_array((int) $pivot->modulo_id, $ids, true);
                if ($selected && $pivot->trashed()) { $pivot->restore(); }
                if ($pivot->habilitado !== $selected) { $pivot->habilitado = $selected; $pivot->save(); }
                if (! $selected && ! $pivot->trashed()) { $pivot->delete(); }
            }
            foreach (array_diff($ids, $actuales->keys()->map(fn ($id) => (int) $id)->all()) as $moduloId) {
                $pivot = new EmpresaModulo(['habilitado' => true]);
                $pivot->empresa_id = $empresa->id; $pivot->modulo_id = $moduloId; $pivot->save();
            }
            $this->log($actor, $empresa, 'modulos', 'Módulos habilitados actualizados.', null, ['modulos' => $ids]);
        });
    }

    public function cambiarEstado(Empresa $empresa, bool $estado, User $actor): Empresa
    {
        return DB::transaction(function () use ($empresa, $estado, $actor): Empresa {
            $empresa->estado = $estado; $empresa->save();
            if (! $estado) { $this->revocarAccesos($empresa); }
            $this->log($actor, $empresa, $estado ? 'activar' : 'desactivar', $estado ? 'Empresa activada.' : 'Empresa desactivada.');
            return $empresa->fresh();
        });
    }

    public function eliminar(Empresa $empresa, User $actor): void
    {
        if ($empresa->estado) { throw new LogicException('La empresa debe estar inactiva antes de enviarla a la papelera.'); }
        if ($this->tieneHistorialOperativo($empresa)) { throw new LogicException('La empresa conserva historial operativo; desactívala en lugar de eliminarla.'); }
        DB::transaction(function () use ($empresa, $actor): void { $empresa->delete(); $this->revocarAccesos($empresa); $this->log($actor, $empresa, 'eliminar', 'Empresa enviada a la papelera.'); });
    }

    public function restaurar(Empresa $empresa, User $actor): Empresa
    {
        return DB::transaction(function () use ($empresa, $actor): Empresa { $empresa->restore(); $empresa->estado = false; $empresa->save(); $this->log($actor, $empresa, 'restaurar', 'Empresa restaurada como inactiva.'); return $empresa->fresh(); });
    }

    private function companyData(array $data): array { $data = array_intersect_key($data, array_flip(['nombre', 'razon_social', 'rtn', 'rubro', 'rubro_otro', 'departamento', 'municipio', 'direccion', 'telefono', 'whatsapp', 'email'])); if (($data['rubro'] ?? null) === 'Otro') { $data['rubro'] = trim((string) ($data['rubro_otro'] ?? 'Otro')); } unset($data['rubro_otro']); return $data; }
    private function uniqueSlug(string $name): string { $base = Str::slug($name); $slug = $base; $i = 1; while (Empresa::withTrashed()->where('slug', $slug)->exists()) { $slug = $base.'-'.$i++; } return $slug; }
    private function log(User $actor, Empresa $empresa, string $action, string $description, ?array $before = null, ?array $after = null): void { $log = new Bitacora; $log->forceFill(['empresa_id' => $empresa->id, 'user_id' => $actor->id, 'modulo' => 'empresas', 'accion' => $action, 'entidad' => 'Empresa', 'registro_id' => $empresa->id, 'descripcion' => $description, 'datos_anteriores' => $before, 'datos_nuevos' => $after]); $log->save(); }
    private function revocarAccesos(Empresa $empresa): void { $ids = $empresa->usuarios()->withTrashed()->pluck('id'); PersonalAccessToken::whereIn('tokenable_id', $ids)->where('tokenable_type', User::class)->delete(); if (config('session.driver') === 'database' && DB::getSchemaBuilder()->hasTable('sessions')) { DB::table('sessions')->whereIn('user_id', $ids)->delete(); } }
    private function tieneHistorialOperativo(Empresa $empresa): bool { foreach (['empleados', 'clientes', 'productos', 'compras', 'ventas', 'nominas', 'cajas', 'cotizaciones', 'gastos', 'movimientosInventario'] as $relation) { if ($empresa->{$relation}()->withTrashed()->exists()) { return true; } } return false; }
}
