<?php

namespace App\Services;

use App\Models\Bitacora;
use App\Models\Empresa;
use App\Models\User;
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
        $companyData = array_diff_key($data, array_flip(['logo', 'logo_remove']));

        try {
            $result = DB::transaction(function () use ($empresa, $companyData, $actor, $file, $remove, $oldLogo, &$newLogo): Empresa {
                if ($companyData !== []) { $this->empresas->actualizar($empresa, $companyData, $actor); }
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
}
