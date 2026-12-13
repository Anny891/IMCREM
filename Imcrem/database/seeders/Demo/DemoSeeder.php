<?php

namespace Database\Seeders\Demo;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use LogicException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new LogicException('El seeder de demostración no se ejecuta en producción.');
        }
        $password = (string) env('IMCREM_DEMO_PASSWORD');
        if ($password === '') {
            throw new LogicException('Define IMCREM_DEMO_PASSWORD solo en el entorno de demostración.');
        }
        $actor = User::where('rol', 'superadmin')->where('estado', true)->first();
        if (!$actor) throw new LogicException('Se requiere un superadministrador activo.');

        $definitions = [
            ['name'=>'Dulcería Vida','slug'=>'demo-dulceria-vida','prefix'=>'DV','cash'=>true,'sales'=>150,'key'=>'dulceria'],
            ['name'=>'Papelería Mundo Creativo','slug'=>'demo-papeleria-mundo-creativo','prefix'=>'PM','cash'=>false,'sales'=>120,'key'=>'papeleria'],
        ];
        $previous = Auth::user();
        Auth::setUser($actor);
        try {
            DB::transaction(function () use ($definitions, $password, $actor): void {
                foreach ($definitions as $definition) {
                    $company = DemoCompanySeeder::existing($definition);
                    if ($company && !DemoCompanySeeder::complete($company, $definition)) {
                        throw new LogicException("La empresa demo {$definition['slug']} existe, pero su carga está incompleta o contiene registros eliminados.");
                    }
                    if ($company) {
                        $this->command?->info("{$definition['name']} ya existe completa; se omitió sin modificarla.");
                        continue;
                    }
                    $company = DemoCompanySeeder::create($definition, $actor->id);
                    DemoCompanySeeder::people($company, $definition, $password, $actor->id);
                    DemoCompanySeeder::catalog($company, $definition, $actor->id);
                    DemoOperationsSeeder::run($company, $definition, $actor->id);
                }
            });
        } finally {
            $previous ? Auth::setUser($previous) : Auth::forgetUser();
        }
    }
}
