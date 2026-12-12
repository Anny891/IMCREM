<?php

namespace App\Services;

use App\Models\Bitacora;
use App\Models\Empresa;
use App\Models\User;
use App\Models\EmpresaModulo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class BusinessEmpresaService
{
    public function __construct(private readonly EmpresaService $empresas) {}

    public function actualizar(Empresa $empresa, array $data, User $actor): Empresa
    {
        $oldLogo = $empresa->logo;
        $newLogo = null;
        $file = $data['logo'] ?? null;
        $remove = (bool) ($data['logo_remove'] ?? false);
        $companyData = array_diff_key($data, array_flip(['logo', 'logo_remove', 'control_caja']));
        $controlCaja = array_key_exists('control_caja', $data) ? (bool) $data['control_caja'] : (bool) $empresa->control_caja;

        try {
            $result = DB::transaction(function () use ($empresa, $companyData, $controlCaja, $actor, $file, $remove, $oldLogo, &$newLogo): Empresa {
                $locked = Empresa::query()->whereKey($empresa->id)->lockForUpdate()->firstOrFail();
                if ($controlCaja && ! $this->cajaHabilitada($locked)) { throw new \LogicException('Habilita el módulo Ventas, caja y cotizaciones antes de activar el control de caja.'); }
                if (! $controlCaja && $locked->control_caja && $locked->cajas()->where('estado', 'abierta')->exists()) { throw new \LogicException('No puedes desactivar el control mientras exista una caja abierta.'); }
                $controlChanged = (bool) $locked->control_caja !== $controlCaja;
                if ($companyData !== []) { $this->empresas->actualizar($locked, $companyData, $actor); }
                if ($controlChanged) { $locked->forceFill(['control_caja' => $controlCaja])->save(); $this->log($actor, $locked, $controlCaja ? 'activar_control_caja' : 'desactivar_control_caja', $controlCaja ? 'Control de caja activado.' : 'Control de caja desactivado.'); }
                $empresa = $locked;
                if ($file instanceof UploadedFile) {
                    $newLogo = $file->store('empresas/'.$empresa->id, 'public');
                    if (! $newLogo) { throw new \RuntimeException('No se pudo almacenar el logotipo.'); }
                    $empresa->forceFill(['logo' => $newLogo]); $empresa->save();
                    $this->log($actor, $empresa, 'logo_actualizado', 'Logotipo empresarial actualizado.');
                } elseif ($remove && $empresa->logo) {
                    $empresa->forceFill(['logo' => null]); $empresa->save();
                    $this->log($actor, $empresa, 'logo_retirado', 'Logotipo empresarial retirado.');
                }
                $logoChanged = $file instanceof UploadedFile || $remove;
                DB::afterCommit(function () use ($oldLogo, $newLogo, $logoChanged): void { if ($logoChanged && $oldLogo && $oldLogo !== $newLogo) { Storage::disk('public')->delete($oldLogo); } });
                return $empresa->fresh(['modulos']);
            });
            return $result;
        } catch (Throwable $exception) {
            if ($newLogo) { Storage::disk('public')->delete($newLogo); }
            throw $exception;
        }
    }

    private function log(User $actor, Empresa $empresa, string $action, string $description): void
    {
        (new Bitacora)->forceFill(['empresa_id' => $empresa->id, 'user_id' => $actor->id, 'modulo' => 'configuracion', 'accion' => $action, 'entidad' => 'Empresa', 'registro_id' => $empresa->id, 'descripcion' => $description])->save();
    }

    private function cajaHabilitada(Empresa $empresa): bool
    {
        return EmpresaModulo::query()->where('empresa_id', $empresa->id)->where('habilitado', true)->whereHas('modulo', fn ($q) => $q->where('codigo', 'ventas_caja_cotizaciones')->where('estado', true))->exists();
    }
}
