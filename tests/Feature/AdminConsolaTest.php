<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Primer administrador desde la consola (instalación nueva sin datos de ejemplo). */
class AdminConsolaTest extends TestCase
{
    use RefreshDatabase;

    public function test_crea_el_primer_administrador_con_contrasena_provisional(): void
    {
        $this->artisan('reservas:admin', ['usuario' => 'Admin2', '--email' => 'admin2@example.com'])
            ->expectsOutputToContain('Contraseña provisional')->assertSuccessful();
        $u = User::where('username', 'admin2')->first();
        $this->assertTrue($u->isAdmin());
        $this->assertTrue($u->must_change_password);
        $this->assertSame('ADM', Department::find($u->department_id)->code);

        $this->artisan('reservas:admin', ['usuario' => 'admin2'])->assertFailed();
        $this->artisan('reservas:admin', ['usuario' => 'mal usuario'])->assertFailed();
        $this->artisan('reservas:admin', ['usuario' => 'sincorreo', '--departamento' => 'sis'])->assertSuccessful();
        $this->assertNull(User::where('username', 'sincorreo')->value('email'));
        $this->assertSame('SIS', User::where('username', 'sincorreo')->first()->department->code);
    }

    public function test_la_cola_en_el_programador_se_puede_desactivar(): void
    {
        $this->assertTrue(config('reservas.queue_in_scheduler'));
        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())->map->command->filter();
        $this->assertTrue($events->contains(fn ($c) => str_contains($c, 'queue:work')));
    }
}
