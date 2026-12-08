<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use LogicException;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $existente = User::withTrashed()
            ->where('rol', 'superadmin')
            ->first();

        if ($existente) {
            if ($existente->trashed() || ! $existente->estado) {
                throw new LogicException(
                    'El superadministrador existente no está activo.'
                );
            }

            return;
        }

        $email = env('IMCREM_SUPERADMIN_EMAIL');
        $username = env('IMCREM_SUPERADMIN_USERNAME');
        $password = env('IMCREM_SUPERADMIN_PASSWORD');

        if (! $email || ! $username || ! $password) {
            throw new LogicException(
                'Faltan las credenciales del superadministrador.'
            );
        }

        $user = new User;

        $user->forceFill([
            'name' => env(
                'IMCREM_SUPERADMIN_NAME',
                'Superadministrador'
            ),
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'rol' => 'superadmin',
            'empresa_id' => null,
            'estado' => true,
            'created_by' => null,
        ]);

        $user->save();
    }
}