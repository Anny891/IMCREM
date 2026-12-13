<?php

namespace Database\Seeders\Demo;

use App\Models\{Empleado,Empresa,User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;

final class DemoEmployeeConsistencySeeder extends Seeder
{
    private const DEMOS = [
        'demo-dulceria-vida' => false,
        'demo-papeleria-mundo-creativo' => true,
    ];

    private const PEOPLE = [
        ['Ana López', 'Vendedor/Cajero'],
        ['Bruno Martínez', 'Encargado de inventario'],
        ['Carla Reyes', 'Encargado de compras'],
        ['Diego Flores', 'Contador'],
        ['Elena Cruz', 'Otro'],
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new LogicException('El seeder demo no se ejecuta en producción.');
        }

        $actor = User::where('rol', 'superadmin')->where('estado', true)->first();
        if (! $actor) throw new LogicException('Se requiere un superadministrador activo.');
        $previous = Auth::user();
        Auth::setUser($actor);

        try {
            DB::transaction(function () use ($actor): void {
                foreach (self::DEMOS as $slug => $papeleria) {
                    $this->repairCompany($slug, $papeleria, $actor->id);
                }
            });
        } finally {
            $previous ? Auth::setUser($previous) : Auth::forgetGuards();
        }
    }

    private function repairCompany(string $slug, bool $papeleria, int $actor): void
    {
        $company = Empresa::where('slug', $slug)->first();
        if (! $company) {
            $this->command?->warn("No se encontró la empresa demo {$slug}; no se modificó.");
            return;
        }
        if ($company->trashed() || ! $company->estado) {
            throw new LogicException("La empresa demo {$slug} está inactiva o en papelera.");
        }

        $targets = [];
        foreach (self::PEOPLE as $index => [$name, $cargo]) {
            $dni = '08011999'.str_pad((string) ($index + 1).($papeleria ? '2' : '1'), 5, '0', STR_PAD_LEFT);
            $employees = Empleado::where('empresa_id', $company->id)->where('dni', $dni)
                ->where('nombre', $name)->where('cargo', $cargo)->get();
            if ($employees->count() !== 1) {
                throw new LogicException("No se pudo identificar de forma única al empleado demo {$name} ({$slug}).");
            }

            $username = 'demo_'.($papeleria ? 'papeleria' : 'dulceria').'-'.($index + 1);
            $user = User::withTrashed()->where('username', $username)->first();
            if ($user && ($user->empresa_id !== $company->id || $user->rol !== 'empleado' || $user->trashed())) {
                throw new LogicException("La cuenta demo {$username} existe fuera del contexto esperado.");
            }
            if (! $user) {
                $password = (string) env('IMCREM_DEMO_PASSWORD');
                if ($password === '') throw new LogicException('Define IMCREM_DEMO_PASSWORD para crear cuentas demo faltantes.');
                $user = new User;
                $user->forceFill(['empresa_id' => $company->id, 'name' => $name, 'username' => $username,
                    'email' => $username.'@example.com', 'password' => Hash::make($password),
                    'rol' => 'empleado', 'estado' => true, 'created_by' => $actor]);
                $user->saveQuietly();
            } elseif ($user->name !== $name || $user->email !== $username.'@example.com') {
                $user->forceFill(['name' => $name, 'email' => $username.'@example.com'])->saveQuietly();
            }
            $targets[] = [$employees->first(), $user];
        }

        foreach ($targets as [$employee]) {
            if ($employee->user_id !== null) $employee->forceFill(['user_id' => null])->saveQuietly();
        }
        foreach ($targets as [$employee, $user]) {
            $employee->forceFill(['user_id' => $user->id, 'email' => $user->email])->saveQuietly();
        }
        $this->command?->info("Cuentas demo revisadas y vinculadas correctamente: {$slug}.");
    }
}
