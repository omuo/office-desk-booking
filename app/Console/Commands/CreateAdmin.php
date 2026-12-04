<?php

namespace App\Console\Commands;

use App\Models\Department;
use App\Models\User;
use App\Services\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Crea el primer administrador en una instalación nueva (sin datos de ejemplo).
 * Muestra una contraseña provisional: en el primer acceso hay que cambiarla y activar el doble factor.
 */
class CreateAdmin extends Command
{
    protected $signature = 'reservas:admin
        {usuario : Usuario de la empresa}
        {--email= : Correo (opcional)}
        {--departamento=ADM : Código del departamento; se crea si no existe}';

    protected $description = 'Crea un administrador con contraseña provisional';

    public function handle(): int
    {
        $username = strtolower(trim($this->argument('usuario')));
        if (! preg_match('/^[a-z0-9._-]{2,30}$/', $username)) {
            $this->error('Usuario no válido: letras, números, punto, guion o guion bajo (2 a 30).');

            return self::FAILURE;
        }
        if (User::where('username', $username)->exists()) {
            $this->error("El usuario $username ya existe.");

            return self::FAILURE;
        }
        $code = strtoupper($this->option('departamento'));
        $dep = Department::firstOrCreate(['code' => $code], ['name' => $code === 'ADM' ? 'Administración' : $code]);
        $password = Str::password(16, symbols: false);
        $user = User::create([
            'username' => $username, 'email' => $this->option('email') ?: null, 'password' => $password,
            'role' => User::ROLE_ADMIN, 'department_id' => $dep->id, 'must_change_password' => true, 'active' => true,
        ]);
        Audit::log('user.created', $user, null, ['username' => $username, 'role' => 'admin', 'origen' => 'consola']);

        $this->info("Administrador $username creado en el departamento $code.");
        $this->line("Contraseña provisional (solo se muestra ahora): <comment>$password</comment>");
        $this->line('En el primer acceso tendrá que cambiarla y activar el doble factor.');

        return self::SUCCESS;
    }
}
