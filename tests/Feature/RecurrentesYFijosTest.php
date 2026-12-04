<?php

namespace Tests\Feature;

use App\Mail\FixedDesksReleasedMail;
use App\Mail\RecurrenceMail;
use App\Models\Booking;
use App\Models\Department;
use App\Models\Desk;
use App\Models\DeskRelease;
use App\Models\FloorPlan;
use App\Models\Profile;
use App\Models\Recurrence;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RecurrentesYFijosTest extends TestCase
{
    use RefreshDatabase;

    private User $miembro;
    private User $otro;
    private Desk $fijo;
    private Desk $gen;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-03 10:00', 'Europe/Madrid'));   // jueves
        $dep = Department::create(['code' => 'PRO', 'name' => 'Programación']);
        $bbdd = Profile::create(['department_id' => $dep->id, 'code' => 'BBDD', 'name' => 'BBDD']);
        $plan = FloorPlan::create(['name' => 'Planta', 'image_path' => 'plans/x.png', 'active' => true]);
        $this->fijo = Desk::create(['floor_plan_id' => $plan->id, 'code' => '1', 'type' => 'fijo', 'profile_id' => $bbdd->id]);
        $this->gen = Desk::create(['floor_plan_id' => $plan->id, 'code' => '45']);
        $this->miembro = User::factory()->create(['username' => 'mruiz', 'department_id' => $dep->id, 'profile_id' => $bbdd->id]);
        $this->otro = User::factory()->create(['department_id' => $dep->id]);
        foreach ([$this->miembro, $this->otro] as $u) {
            $u->forceFill(['two_factor_secret' => 'X', 'two_factor_confirmed_at' => now()])->save();
        }
    }

    private function as(User $u): static
    {
        return $this->actingAs($u)->withSession(['2fa_passed' => true]);
    }

    public function test_serie_de_lunes_a_viernes_salta_los_dias_ocupados(): void
    {
        // El martes 8 ya tiene otra reserva del propio usuario en otra mesa
        app(BookingService::class)->book($this->miembro, $this->gen, '2026-12-08', 9, 12);

        $this->as($this->miembro)->post('/reservas/recurrente', [
            'desk_id' => $this->fijo->id, 'dias' => [1, 2, 3, 4, 5], 'desde_fecha' => '2026-12-07', 'hasta_fecha' => '2026-12-13', 'desde' => 7, 'hasta' => 15,
        ])->assertRedirect('/mis-reservas')->assertSessionHas('skipped');

        $rec = Recurrence::first();
        $dates = Booking::where('recurrence_id', $rec->id)->orderBy('date')->get()->map(fn ($b) => $b->date->toDateString())->all();
        $this->assertSame(['2026-12-07', '2026-12-09', '2026-12-10', '2026-12-11'], $dates);   // sin el 8 ni el fin de semana
        Mail::assertQueued(RecurrenceMail::class, fn ($m) => $m->count === 4 && array_key_exists('2026-12-08', $m->skipped));
        $this->as($this->miembro)->get('/mis-reservas')->assertSee('Series recurrentes')->assertSee('L M X J V');
    }

    public function test_solo_usuarios_con_perfil_y_sus_fijos(): void
    {
        $this->as($this->otro)->get('/reservas/recurrente')->assertForbidden();
        $this->as($this->miembro)->post('/reservas/recurrente', [
            'desk_id' => $this->gen->id, 'dias' => [1], 'desde_fecha' => '2026-12-07', 'hasta_fecha' => '2026-12-31', 'desde' => 7, 'hasta' => 15,
        ])->assertSessionHas('error');
        $this->assertSame(0, Booking::count());
    }

    public function test_no_supera_la_antelacion_maxima(): void
    {
        $this->as($this->miembro)->post('/reservas/recurrente', [
            'desk_id' => $this->fijo->id, 'dias' => [1], 'desde_fecha' => '2026-12-07', 'hasta_fecha' => '2027-06-30', 'desde' => 7, 'hasta' => 15,
        ])->assertSessionHas('error');
        $this->assertSame(0, Recurrence::count());
    }

    public function test_cancelar_la_serie_anula_solo_lo_futuro(): void
    {
        $this->as($this->miembro)->post('/reservas/recurrente', [
            'desk_id' => $this->fijo->id, 'dias' => [4, 5], 'desde_fecha' => '2026-12-03', 'hasta_fecha' => '2026-12-11', 'desde' => 9, 'hasta' => 15,
        ]);
        // Hoy (jueves 3, 9–15) ya ha empezado a las 10:00
        $rec = Recurrence::first();
        $this->as($this->miembro)->post("/reservas/recurrente/{$rec->id}/cancelar")->assertSessionHas('status');
        $this->assertSame(1, Booking::active()->where('recurrence_id', $rec->id)->count());   // la de hoy sigue
        $this->assertNotNull($rec->fresh()->cancelled_at);
        $this->as($this->otro)->post("/reservas/recurrente/{$rec->id}/cancelar")->assertForbidden();
    }

    public function test_liberacion_de_fijos_a_las_22_del_dia_anterior(): void
    {
        Setting::set('correo_admin', 'oficina@example.com');
        $this->artisan('desks:release-fixed');                         // 10:00: todavía no
        Carbon::setTestNow(Carbon::parse('2026-12-03 21:59', 'Europe/Madrid'));
        $this->artisan('desks:release-fixed');                         // 21:59: todavía no
        $this->assertSame(0, DeskRelease::count());

        Carbon::setTestNow(Carbon::parse('2026-12-03 22:00', 'Europe/Madrid'));
        $this->artisan('desks:release-fixed')->assertSuccessful();
        $this->assertTrue(DeskRelease::where('desk_id', $this->fijo->id)->whereDate('date', '2026-12-04')->exists());
        Mail::assertQueued(FixedDesksReleasedMail::class, fn ($m) => $m->hasTo('oficina@example.com') && $m->desks[0]['label'] === 'PRO-BBDD');

        // Ya liberado y con la pradera llena: otra persona puede reservarlo para mañana
        app(BookingService::class)->book(User::factory()->create(), $this->gen, '2026-12-04', 7, 15);
        app(BookingService::class)->book($this->otro, $this->fijo, '2026-12-04', 7, 15);
        $this->assertSame(1, Booking::where('desk_id', $this->fijo->id)->count());

        // Idempotente: una segunda ejecución no duplica ni reenvía
        $this->artisan('desks:release-fixed');
        Mail::assertQueuedCount(1);
    }

    public function test_no_se_libera_si_alguien_del_perfil_ha_reservado(): void
    {
        app(BookingService::class)->book($this->miembro, $this->fijo, '2026-12-04', 7, 11);
        Carbon::setTestNow(Carbon::parse('2026-12-03 22:05', 'Europe/Madrid'));
        $this->artisan('desks:release-fixed');
        $this->assertSame(0, DeskRelease::count());
        Mail::assertNotQueued(FixedDesksReleasedMail::class);
    }

    public function test_la_hora_de_liberacion_es_configurable(): void
    {
        Setting::set('liberacion_fijos_hora', '16:30');
        Carbon::setTestNow(Carbon::parse('2026-12-03 15:00', 'Europe/Madrid'));
        $this->artisan('desks:release-fixed');
        $this->assertSame(0, DeskRelease::count());
        Carbon::setTestNow(Carbon::parse('2026-12-03 16:30', 'Europe/Madrid'));
        $this->artisan('desks:release-fixed');
        $this->assertSame(1, DeskRelease::count());
    }
}
