<?php

namespace Tests\Feature;

use App\Mail\BookingMail;
use App\Models\Booking;
use App\Models\BookingHold;
use App\Models\Department;
use App\Models\Desk;
use App\Models\FloorPlan;
use App\Models\Setting;
use App\Models\User;
use App\Services\IcsBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MisReservasTest extends TestCase
{
    use RefreshDatabase;

    private User $u;
    private Desk $desk;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-03 10:20', 'Europe/Madrid'));
        Mail::fake();
        $dep = Department::create(['code' => 'PRO', 'name' => 'Programación']);
        $plan = FloorPlan::create(['name' => 'Planta', 'image_path' => 'plans/x.png', 'active' => true]);
        $this->desk = Desk::create(['floor_plan_id' => $plan->id, 'code' => '45']);
        $this->u = User::factory()->create(['username' => 'mruiz', 'email' => 'mruiz@example.com', 'department_id' => $dep->id]);
        $this->u->forceFill(['two_factor_secret' => 'X', 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($this->u)->withSession(['2fa_passed' => true]);
    }

    private function booking(string $date, int $s, int $e, ?User $u = null): Booking
    {
        return Booking::create(['desk_id' => $this->desk->id, 'user_id' => ($u ?? $this->u)->id, 'date' => $date, 'start_hour' => $s, 'end_hour' => $e]);
    }

    public function test_confirmar_envia_correo_con_ics_y_copia_al_admin(): void
    {
        Setting::set('correo_admin', 'oficina@example.com');
        $this->post('/reservas/pre', ['desk_id' => $this->desk->id, 'fecha' => '2026-12-04', 'desde' => 7, 'hasta' => 15]);
        $this->post('/reservas/confirmar/'.BookingHold::first()->token);

        Mail::assertQueued(BookingMail::class, function (BookingMail $m) {

            return $m->hasTo('mruiz@example.com') && $m->hasCc('oficina@example.com') && $m->kind === 'confirmed'
                && str_contains($m->envelope()->subject, 'Reserva confirmada: puesto 45');
        });
    }

    public function test_el_ics_es_valido_y_la_cancelacion_usa_el_mismo_uid(): void
    {
        $b = $this->booking('2026-12-04', 7, 15);
        $ics = app(IcsBuilder::class);
        $req = $ics->build($b, 'REQUEST');
        $can = $ics->build($b, 'CANCEL');

        $this->assertStringContainsString("METHOD:REQUEST\r\n", $req);
        $this->assertStringContainsString("DTSTART:20261204T060000Z\r\n", $req);   // 07:00 en Madrid (invierno) = 06:00 UTC
        $this->assertStringContainsString("DTEND:20261204T140000Z\r\n", $req);
        $this->assertStringContainsString('STATUS:CANCELLED', $can);
        preg_match('/UID:(\S+)/', $req, $a);
        preg_match('/UID:(\S+)/', $can, $c);
        $this->assertSame($a[1], $c[1]);
        foreach (explode("\r\n", $req) as $line) {
            $this->assertLessThanOrEqual(75, strlen($line), "Línea demasiado larga: $line");
        }
    }

    public function test_la_mail_se_renderiza(): void
    {
        $b = $this->booking('2026-12-04', 7, 15);
        $html = (new BookingMail($b))->render();
        $this->assertStringContainsString('Reserva confirmada', $html);
        $this->assertStringContainsString('PRO-mruiz', $html);
        $this->assertStringContainsString('check-in', $html);
    }

    public function test_pantalla_mis_reservas_separa_proximas_e_historial(): void
    {
        $this->booking('2026-12-04', 7, 15);
        $this->booking('2026-12-01', 7, 15);
        $this->booking('2026-12-03', 7, 10);      // terminó a las 10, ahora son 10:20
        $r = $this->get('/mis-reservas')->assertOk();
        $r->assertSeeInOrder(['Próximas', '07:00 a 15:00', 'Historial', '03/12/2026', '01/12/2026']);
    }

    public function test_cancelar_una_reserva_futura(): void
    {
        $b = $this->booking('2026-12-04', 7, 15);
        $this->post("/mis-reservas/{$b->id}/cancelar")->assertSessionHas('status');
        $this->assertSame(Booking::CANCELLED, $b->fresh()->status);
        Mail::assertQueued(BookingMail::class, fn ($m) => $m->kind === 'cancelled');
        // El puesto vuelve a estar libre para otros
        $this->assertFalse(Booking::active()->where('desk_id', $this->desk->id)->overlapping('2026-12-04', 7, 15)->exists());
    }

    public function test_terminar_antes_una_reserva_en_curso_libera_el_resto(): void
    {
        $b = $this->booking('2026-12-03', 9, 15);        // en curso (son las 10:20)
        $this->post("/mis-reservas/{$b->id}/cancelar")->assertSessionHas('status');
        $this->assertSame(11, $b->fresh()->end_hour);
        $this->assertSame(Booking::CONFIRMED, $b->fresh()->status);
    }

    public function test_no_se_puede_cancelar_lo_de_otro_ni_lo_terminado(): void
    {
        $otro = User::factory()->create(['department_id' => $this->u->department_id]);
        $ajena = $this->booking('2026-12-04', 7, 15, $otro);
        $this->post("/mis-reservas/{$ajena->id}/cancelar")->assertForbidden();

        $pasada = $this->booking('2026-12-01', 7, 15);
        $this->post("/mis-reservas/{$pasada->id}/cancelar")->assertSessionHas('error');
        $this->assertSame(Booking::CONFIRMED, $pasada->fresh()->status);
    }

    public function test_la_cola_de_correo_esta_programada(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('queue:work')->assertSuccessful();
    }
}
