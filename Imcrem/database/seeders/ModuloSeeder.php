<?php

namespace Database\Seeders;

use App\Models\Modulo;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use LogicException;

class ModuloSeeder extends Seeder
{
    public function run(): void
    {
        $actor = User::where('rol', 'superadmin')
            ->where('estado', true)
            ->first();

        if (! $actor) {
            throw new LogicException(
                'No existe un superadministrador activo.'
            );
        }

        $previous = Auth::user();

        Auth::setUser($actor);

        try {
            $modulos = [
                [
                    'superadministracion',
                    'Superadministración'
                ],
                [
                    'administracion_nominas',
                    'Administración y nóminas'
                ],
                [
                    'gestion_comercial',
                    'Gestión comercial'
                ],
                [
                    'compras_inventario',
                    'Compras e inventario'
                ],
                [
                    'ventas_caja_cotizaciones',
                    'Ventas, caja y cotizaciones'
                ],
                [
                    'gestion_financiera',
                    'Gestión financiera'
                ],
                [
                    'inteligencia_empresarial',
                    'Inteligencia empresarial'
                ],
            ];

            foreach ($modulos as [$codigo, $nombre]) {

                $modulo = Modulo::withTrashed()
                    ->firstOrNew(['codigo' => $codigo]);

                if ($modulo->exists) {
                    continue;
                }

                $modulo->forceFill([
                    'nombre' => $nombre,
                    'descripcion' => $nombre,
                    'estado' => true,
                ]);

                $modulo->save();
            }

        } finally {
            if ($previous !== null) {
                Auth::setUser($previous);
            } else {
                Auth::forgetUser();
            }
        }
    }
}