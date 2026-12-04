<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Datos de EJEMPLO solo para desarrollo. Los departamentos y perfiles reales
 * se darán de alta desde el panel de administración.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $deps = collect([
            ['PRO', 'Programación'], ['SIS', 'Sistemas'], ['SOP', 'Soporte'], ['ADM', 'Administración'],
        ])->mapWithKeys(fn ($d) => [$d[0] => Department::create(['code' => $d[0], 'name' => $d[1]])]);

        $bbdd = Profile::create(['department_id' => $deps['PRO']->id, 'code' => 'BBDD', 'name' => 'Programador de base de datos']);
        $red  = Profile::create(['department_id' => $deps['SIS']->id, 'code' => 'RED', 'name' => 'Administrador de redes']);

        $pass = Str::password(16, symbols: false);
        User::create([
            'username' => 'admin', 'email' => 'admin@reservas.local', 'password' => $pass,
            'role' => User::ROLE_ADMIN, 'department_id' => $deps['SIS']->id, 'must_change_password' => false,
        ]);
        $this->command?->warn("Usuario admin creado. Contraseña de desarrollo: $pass");

        User::factory()->create(['username' => 'mruiz', 'department_id' => $deps['PRO']->id, 'profile_id' => $bbdd->id]);
        User::factory()->create(['username' => 'jperez', 'department_id' => $deps['SOP']->id]);
        User::factory()->create(['username' => 'lgarcia', 'department_id' => $deps['SIS']->id, 'profile_id' => $red->id]);
        foreach ($deps as $dep) {
            User::factory()->count(3)->create(['department_id' => $dep->id]);
        }

        // Plano de ejemplo (24 puestos, todos en la pradera hasta asignarlos en administración)
        \Illuminate\Support\Facades\Artisan::call('plan:import');
        $this->command?->info(trim(\Illuminate\Support\Facades\Artisan::output()));
    }
}
