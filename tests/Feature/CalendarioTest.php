<?php

namespace Tests\Feature;

use App\Mail\BookingMail;
use App\Models\Booking;
use App\Models\ClosedDay;
use App\Models\Department;
use App\Models\Desk;
use App\Models\DeskRelease;
use App\Models\FloorPlan;
use App\Models\Profile;
use App\Models\Recurrence;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingException;
use App\Services\BookingService;
use App\Services\RecurrenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CalendarioTest extends TestCase
{
    use RefreshDatabase;

    private User $u;
    private Desk $gen;
    private Desk $fijo;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-03 10:00', 'Europe/Madrid'));   // jueves
        $dep = Department::create(['code' => 'PRO', 'name' => 'Programación']);
        $bbdd = Profile::create(['department_id' => $dep->id, 'code' => 'BBDD', 'name' => 'BBDD']);
        $plan = FloorPlan::create(['name' => 'Planta', 'image_path' => 'plans/x.png', 'active' => true]);
        $this->gen = Desk::create(['floor_plan_id' => $plan->id, 'code' => '45']);
        $this->fijo = Desk::create(['floor_plan_id' => $plan->id, 'code' => '1', 'type' => 'fijo', 'profile_id' => $bbdd->id]);
        $this->u = User::factory()->create(['department_id' => $dep->id, 'profile_id' => $bbdd->id]);
    }

    private function admin(): void
    {
        $a = User::factory()->create(['role' => 'admin', 'department_id' => $this->u->department_id]);
        $a->forceFill(['two_factor_secret' => 'X', 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($a)->withSession(['2fa_passed' => true]);
    }

    public function test_no_se_reserva_en_fin_de_semana_ni_festivo(): void
    {
        $svc = app(BookingService::class);
        try {
            $svc->book($this->u, $this->gen, '2026-12-05', 7, 15);   // sábado
            $this->fail('Sábado no laborable');
        } catch (BookingException $e) {
            $this->assertStringContainsString('no abre los sábados', $e->getMessage());
        }
        ClosedDay::create(['date' => '2026-12-08', 'name' => 'Inmaculada Concepción']);
        $this->expectExceptionMessage('Inmaculada Concepción');
        $svc->book($this->u, $this->gen, '2026-12-08', 7, 15);
    }

    public function test_el_sabado_se_puede_habilitar_en_parametros(): void
    {
        Setting::set('dias_laborables', [1, 2, 3, 4, 5, 6]);
        app(BookingService::class)->book($this->u, $this->gen, '2026-12-05', 7, 15);
        $this->assertSame(1, Booking::count());
    }

    public function test_la_serie_salta_festivos_y_lo_indica(): void
    {
        ClosedDay::create(['date' => '2026-12-08', 'name' => 'Inmaculada Concepción']);
        [$rec, $created, $skipped] = app(RecurrenceService::class)->create($this->u, $this->fijo, [1, 2, 3, 4, 5], '2026-12-07', '2026-12-11', 7, 15);
        $this->assertSame(4, $created);
        $this->assertStringContainsString('Inmaculada', $skipped['2026-12-08']);
    }

    public function test_no_se_liberan_fijos_para_un_dia_cerrado(): void
    {
        ClosedDay::create(['date' => '2026-12-04', 'name' => 'Cierre']);
        Carbon::setTestNow(Carbon::parse('2026-12-03 14:10', 'Europe/Madrid'));
        $this->artisan('desks:release-fixed');
        $this->assertSame(0, DeskRelease::count());
    }

    public function test_el_dia_por_defecto_salta_al_siguiente_abierto(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-04 16:00', 'Europe/Madrid'));   // viernes, ya cerrado el horario
        ClosedDay::create(['date' => '2026-12-07', 'name' => 'Puente']);
        $this->assertSame('2026-12-08', app(BookingService::class)->defaultDay()->toDateString());
    }

    public function test_la_pantalla_avisa_de_que_esta_cerrada(): void
    {
        $this->u->forceFill(['two_factor_secret' => 'X', 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($this->u)->withSession(['2fa_passed' => true])
            ->get('/?fecha=2026-12-05')->assertOk()->assertSee('La oficina no abre los sábados')->assertSee('Ese día no se reserva');
    }

    public function test_admin_anade_cierre_y_se_cancelan_las_reservas_afectadas(): void
    {
        $b = app(BookingService::class)->book($this->u, $this->gen, '2026-12-24', 7, 15);
        $this->admin();
        $this->get('/admin/calendario')->assertOk();
        $this->post('/admin/calendario', ['desde' => '2026-12-24', 'hasta' => '2026-12-31', 'name' => 'Cierre de Navidad'])->assertSessionHas('status');
        $this->assertSame(8, ClosedDay::count());
        $this->assertSame(Booking::CANCELLED, $b->fresh()->status);
        Mail::assertQueued(BookingMail::class, fn ($m) => $m->kind === 'cancelled');

        $this->delete('/admin/calendario/'.ClosedDay::first()->id)->assertSessionHas('status');
        $this->assertSame(7, ClosedDay::count());
    }
}
