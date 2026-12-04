<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingHold;
use App\Models\Department;
use App\Models\Desk;
use App\Models\DeskRelease;
use App\Models\FloorPlan;
use App\Models\Profile;
use App\Models\User;
use App\Services\Availability;
use App\Services\BookingException;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReservaTest extends TestCase
{
    use RefreshDatabase;

    private BookingService $svc;
    private FloorPlan $plan;
    private Department $dep;
    private Profile $bbdd;
    private Desk $gen;
    private Desk $gen2;
    private Desk $fijo;
    private string $day = '2026-12-03';   // jueves

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-03 08:30', 'Europe/Madrid'));
        $this->svc = app(BookingService::class);
        $this->dep = Department::create(['code' => 'PRO', 'name' => 'Programación']);
        $this->bbdd = Profile::create(['department_id' => $this->dep->id, 'code' => 'BBDD', 'name' => 'BBDD']);
        $this->plan = FloorPlan::create(['name' => 'Planta', 'image_path' => 'plans/x.png', 'active' => true]);
        $this->gen = Desk::create(['floor_plan_id' => $this->plan->id, 'code' => '45']);
        $this->gen2 = Desk::create(['floor_plan_id' => $this->plan->id, 'code' => '46']);
        $this->fijo = Desk::create(['floor_plan_id' => $this->plan->id, 'code' => '1', 'type' => 'fijo', 'profile_id' => $this->bbdd->id]);
    }

    private function user(array $a = []): User
    {
        return User::factory()->create(array_merge(['department_id' => $this->dep->id], $a));
    }

    private function book(User $u, Desk $d, int $s = 9, int $e = 15, ?string $day = null): Booking
    {
        $h = $this->svc->hold($u, $d, $day ?? $this->day, $s, $e);

        return $this->svc->confirm($u, $h->token);
    }

    public function test_validacion_de_la_franja(): void
    {
        foreach ([['2026-12-02', 9, 15, 'pasados'], [$this->day, 6, 10, 'horario'], [$this->day, 10, 10, 'horario'],
                  ['2027-04-12', 9, 15, 'antelación'], [$this->day, 7, 8, 'terminado']] as [$d, $s, $e, $msg]) {
            try {
                $this->svc->window($d, $s, $e);
                $this->fail("Debía rechazar $d $s-$e");
            } catch (BookingException $ex) {
                $this->assertStringContainsString($msg, $ex->getMessage());
            }
        }
        $this->assertSame([$this->day, 8, 15], $this->svc->window($this->day, 8, 15));  // la hora en curso sí
    }

    public function test_reserva_normal_y_etiqueta_del_ocupante(): void
    {
        $u = $this->user(['username' => 'mruiz']);
        $b = $this->book($u, $this->gen);
        $this->assertSame(Booking::CONFIRMED, $b->status);
        $this->assertFalse(BookingHold::exists());

        $otro = $this->user();
        $st = collect(app(Availability::class)->forWindow($this->plan, $otro, $this->day, 9, 15))->keyBy('code');
        $this->assertSame('ocupado', $st['45']['state']);
        $this->assertSame('PRO-mruiz', $st['45']['label']);
        $this->assertSame('mio', collect(app(Availability::class)->forWindow($this->plan, $u, $this->day, 9, 15))->firstWhere('code', '45')['state']);
    }

    public function test_dos_personas_no_pueden_reservar_el_mismo_puesto_y_franja(): void
    {
        $a = $this->user(); $b = $this->user();
        $holdA = $this->svc->hold($a, $this->gen, $this->day, 9, 15);

        // B ve el puesto "en proceso" y no puede apartarlo
        $this->assertSame('en_proceso', collect(app(Availability::class)->forWindow($this->plan, $b, $this->day, 9, 15))->firstWhere('code', '45')['state']);
        $this->expectExceptionMessage('Otra persona está reservando');
        try {
            $this->svc->hold($b, $this->gen, $this->day, 10, 12);
        } finally {
            $this->svc->confirm($a, $holdA->token);
            $this->assertSame(1, Booking::count());
        }
    }

    public function test_franjas_que_no_se_solapan_son_compatibles(): void
    {
        $this->book($this->user(), $this->gen, 9, 11);
        $this->book($this->user(), $this->gen, 11, 15);
        $this->assertSame(2, Booking::where('desk_id', $this->gen->id)->count());
        $this->expectExceptionMessage('acaba de ser reservado');
        $this->book($this->user(), $this->gen, 10, 12);
    }

    public function test_una_persona_puede_encadenar_mesas_pero_no_solapar(): void
    {
        $u = $this->user();
        $this->book($u, $this->gen, 9, 11);
        $this->book($u, $this->gen2, 11, 15);              // cambia de mesa a media mañana
        $this->expectExceptionMessage('Ya tienes una reserva');
        $gen3 = Desk::create(['floor_plan_id' => $this->plan->id, 'code' => '47']);
        $this->book($u, $gen3, 10, 12);   // mesa libre, pero el usuario ya está ocupado a esa hora
    }

    public function test_puesto_fijo_solo_para_su_perfil_salvo_liberado(): void
    {
        $miembro = $this->user(['profile_id' => $this->bbdd->id]);
        $otro = $this->user();
        try {
            $this->book($otro, $this->fijo);
            $this->fail('Un no-miembro no debe reservar un fijo');
        } catch (BookingException $e) {
            $this->assertStringContainsString('fijo de otro perfil', $e->getMessage());
        }
        $this->assertSame('no_disponible', collect(app(Availability::class)->forWindow($this->plan, $otro, $this->day, 9, 15))->firstWhere('code', '1')['state']);

        DeskRelease::create(['desk_id' => $this->fijo->id, 'date' => $this->day]);
        try {
            $this->book($otro, $this->fijo);                // liberado, pero queda sitio en la pradera
            $this->fail('Con sitio en la pradera no se puede ocupar un fijo liberado');
        } catch (BookingException $e) {
            $this->assertStringContainsString('pradera', $e->getMessage());
        }
        $this->book($this->user(), $this->gen);
        $this->book($this->user(), $this->gen2);            // pradera llena
        $this->book($otro, $this->fijo);                    // ya puede
        $this->assertSame(1, Booking::where('desk_id', $this->fijo->id)->count());
        $this->assertNotNull($miembro);
    }

    public function test_pre_reserva_caducada_no_se_puede_confirmar(): void
    {
        $u = $this->user();
        $h = $this->svc->hold($u, $this->gen, $this->day, 9, 15);
        Carbon::setTestNow(now()->addMinutes(4));
        $this->expectExceptionMessage('caducado');
        $this->svc->confirm($u, $h->token);
    }

    public function test_no_se_confirma_la_pre_reserva_de_otro(): void
    {
        $h = $this->svc->hold($this->user(), $this->gen, $this->day, 9, 15);
        $this->expectException(BookingException::class);
        $this->svc->confirm($this->user(), $h->token);
    }

    public function test_un_puesto_inactivo_no_se_reserva(): void
    {
        $this->gen->update(['active' => false]);
        $this->expectExceptionMessage('no está disponible');
        $this->book($this->user(), $this->gen->fresh());
    }

    public function test_flujo_completo_por_la_web(): void
    {
        $u = $this->user(['username' => 'mruiz']);
        $u->forceFill(['two_factor_secret' => 'X', 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($u)->withSession(['2fa_passed' => true]);

        $this->get('/?fecha='.$this->day.'&desde=9&hasta=15')->assertOk()->assertSee('puestos libres')->assertSee('45');
        $r = $this->post('/reservas/pre', ['desk_id' => $this->gen->id, 'fecha' => $this->day, 'desde' => 9, 'hasta' => 15]);
        $token = BookingHold::first()->token;
        $r->assertRedirect("/reservas/confirmar/$token");
        $this->get("/reservas/confirmar/$token")->assertOk()->assertSee('Confirma tu reserva')->assertSee('45')->assertSee('PRO-mruiz');
        $this->post("/reservas/confirmar/$token")->assertRedirect()->assertSessionHas('status');
        $this->assertSame(1, Booking::count());

        // Intento sobre un fijo ajeno: mensaje de error, sin 500
        $this->post('/reservas/pre', ['desk_id' => $this->fijo->id, 'fecha' => $this->day, 'desde' => 9, 'hasta' => 15])->assertSessionHas('error');
        $this->getJson('/disponibilidad?fecha='.$this->day.'&desde=9&hasta=15')->assertOk()->assertJsonCount(3);
    }

    public function test_no_se_puede_borrar_un_puesto_con_reservas(): void
    {
        $admin = $this->user(['role' => 'admin']);
        $admin->forceFill(['two_factor_secret' => 'X', 'two_factor_confirmed_at' => now()])->save();
        $this->book($this->user(), $this->gen);
        $this->actingAs($admin)->withSession(['2fa_passed' => true])->delete("/admin/plano/puestos/{$this->gen->id}")->assertSessionHasErrors('code');
        $this->assertNotNull(Desk::find($this->gen->id));
    }
}
