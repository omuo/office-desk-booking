<?php

namespace Tests\Feature;

use App\Mail\FixedDesksReleasedMail;
use App\Models\Booking;
use App\Models\BookingHold;
use App\Models\Department;
use App\Models\Desk;
use App\Models\DeskRelease;
use App\Models\FloorPlan;
use App\Models\Profile;
use App\Models\Setting;
use App\Models\User;
use App\Services\Availability;
use App\Services\BookingException;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Puestos en la pradera y desbordamiento a los fijos:
 * - la víspera a las 22:00 se libera cada fijo sin reservas de su perfil;
 * - alguien de fuera del perfil solo puede ocupar un fijo liberado si la pradera está llena en su franja;
 * - si alguien del perfil lo reserva (aunque sea parte del día), queda reservado para el perfil.
 */
class PraderaYDesbordamientoTest extends TestCase
{
    use RefreshDatabase;

    private BookingService $svc;
    private FloorPlan $plan;
    private Department $dep;
    private Profile $bbdd;
    private Desk $p1;
    private Desk $p2;
    private Desk $fijo;
    private User $miembro;
    private User $otro;
    private string $day = '2026-12-04';   // viernes

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-03 22:10', 'Europe/Madrid'));   // jueves, después de la liberación
        $this->svc = app(BookingService::class);
        $this->dep = Department::create(['code' => 'PRO', 'name' => 'Programación']);
        $this->bbdd = Profile::create(['department_id' => $this->dep->id, 'code' => 'BBDD', 'name' => 'BBDD']);
        $this->plan = FloorPlan::create(['name' => 'Planta', 'image_path' => 'plans/x.png', 'active' => true]);
        $this->p1 = Desk::create(['floor_plan_id' => $this->plan->id, 'code' => '45']);
        $this->p2 = Desk::create(['floor_plan_id' => $this->plan->id, 'code' => '46']);
        $this->fijo = Desk::create(['floor_plan_id' => $this->plan->id, 'code' => '1', 'type' => 'fijo', 'profile_id' => $this->bbdd->id]);
        $this->miembro = $this->user(['profile_id' => $this->bbdd->id]);
        $this->otro = $this->user();
    }

    private function user(array $a = []): User
    {
        return User::factory()->create(array_merge(['department_id' => $this->dep->id], $a));
    }

    private function book(User $u, Desk $d, int $s = 7, int $e = 15): Booking
    {
        return $this->svc->confirm($u, $this->svc->hold($u, $d, $this->day, $s, $e)->token);
    }

    private function release(): void
    {
        DeskRelease::create(['desk_id' => $this->fijo->id, 'date' => $this->day]);
    }

    private function state(User $u, int $s = 7, int $e = 15): array
    {
        return collect(app(Availability::class)->forWindow($this->plan, $u, $this->day, $s, $e))->firstWhere('code', '1');
    }

    private function assertDenied(User $u, Desk $d, string $text, int $s = 7, int $e = 15): void
    {
        try {
            $this->book($u, $d, $s, $e);
            $this->fail('La reserva no debería permitirse');
        } catch (BookingException $ex) {
            $this->assertStringContainsString($text, $ex->getMessage());
        }
    }

    public function test_los_puestos_generales_se_llaman_pradera(): void
    {
        $this->assertSame('pradera', $this->p1->type);
        $this->assertSame('45', $this->p1->code);
        $this->assertSame('Pradera', $this->p1->label);
        $this->assertSame('Pradera', $this->p1->type_name);
        $this->assertSame('22:00', Setting::get('liberacion_fijos_hora'));
    }

    public function test_sin_liberar_no_se_puede_aunque_la_pradera_este_llena(): void
    {
        $this->book($this->user(), $this->p1);
        $this->book($this->user(), $this->p2);
        $this->assertDenied($this->otro, $this->fijo, 'fijo de otro perfil');
        $this->assertSame('no_disponible', $this->state($this->otro)['state']);
    }

    public function test_liberado_con_sitio_en_la_pradera_no_se_puede(): void
    {
        $this->release();
        $this->book($this->user(), $this->p1);                  // queda p2
        $this->assertDenied($this->otro, $this->fijo, 'Queda sitio en la pradera');
        $st = $this->state($this->otro);
        $this->assertSame('no_disponible', $st['state']);
        $this->assertStringContainsString('queda sitio en la pradera', $st['note']);
        $this->assertFalse($st['overflow']);
    }

    public function test_liberado_y_pradera_llena_se_puede(): void
    {
        $this->release();
        $this->book($this->user(), $this->p1);
        $this->book($this->user(), $this->p2);
        $st = $this->state($this->otro);
        $this->assertSame('libre', $st['state']);
        $this->assertTrue($st['overflow']);
        $this->book($this->otro, $this->fijo);
        $this->assertSame($this->otro->id, Booking::where('desk_id', $this->fijo->id)->value('user_id'));
    }

    public function test_la_pradera_llena_se_mira_en_la_franja_pedida(): void
    {
        $this->release();
        $this->book($this->user(), $this->p1, 7, 11);           // p1 libre de 11 a 15
        $this->book($this->user(), $this->p2, 7, 15);
        $this->assertSame('libre', $this->state($this->otro, 7, 11)['state']);
        $this->assertSame('no_disponible', $this->state($this->otro, 11, 15)['state']);
        $this->assertDenied($this->otro, $this->fijo, 'pradera', 11, 15);
        $this->book($this->otro, $this->fijo, 7, 11);           // de 7 a 11 sí está llena
    }

    public function test_pradera_cubierta_a_trozos_cuenta_como_llena(): void
    {
        // Ningún puesto de la pradera está libre las 8 horas seguidas
        $this->release();
        $this->book($this->user(), $this->p1, 7, 11);
        $this->book($this->user(), $this->p1, 11, 15);
        $this->book($this->user(), $this->p2, 9, 13);
        $this->book($this->otro, $this->fijo, 7, 15);
        $this->assertSame(1, Booking::where('desk_id', $this->fijo->id)->count());
    }

    public function test_una_pre_reserva_ajena_en_la_pradera_cuenta_como_ocupada_y_la_propia_no(): void
    {
        $this->release();
        $this->book($this->user(), $this->p1);
        $this->svc->hold($this->user(), $this->p2, $this->day, 7, 15);   // otra persona está reservando p2
        $this->assertSame('libre', $this->state($this->otro)['state']);

        BookingHold::query()->delete();
        $this->svc->hold($this->otro, $this->p2, $this->day, 7, 15);     // es el propio usuario quien tiene p2 apartado
        $this->assertSame('no_disponible', $this->state($this->otro)['state']);
    }

    public function test_el_perfil_sigue_pudiendo_reservar_su_fijo_liberado(): void
    {
        $this->release();
        $this->assertSame('libre', $this->state($this->miembro)['state']);
        $this->book($this->miembro, $this->fijo, 7, 11);        // la pradera tiene sitio, pero es su puesto
        $this->assertSame(1, Booking::where('desk_id', $this->fijo->id)->count());
    }

    public function test_si_el_perfil_reserva_aunque_sea_parte_del_dia_queda_reservado(): void
    {
        $this->release();
        $this->book($this->user(), $this->p1);
        $this->book($this->user(), $this->p2);
        $this->book($this->miembro, $this->fijo, 7, 9);         // solo dos horas
        $this->assertDenied($this->otro, $this->fijo, 'alguien de ese perfil', 11, 15);
        $st = $this->state($this->otro, 11, 15);
        $this->assertSame('no_disponible', $st['state']);
        $this->assertStringContainsString('alguien de su perfil', $st['note']);
    }

    public function test_si_se_libera_un_sitio_en_la_pradera_ya_no_se_puede_confirmar_el_fijo(): void
    {
        $this->release();
        $this->book($this->user(), $this->p1);
        $b = $this->book($this->user(), $this->p2);
        $hold = $this->svc->hold($this->otro, $this->fijo, $this->day, 7, 15);   // pradera llena al apartarlo
        $b->update(['status' => Booking::CANCELLED, 'cancelled_at' => now()]);   // alguien cancela en la pradera
        $this->expectExceptionMessage('Queda sitio en la pradera');
        $this->svc->confirm($this->otro, $hold->token);
    }

    public function test_los_puestos_de_pradera_inactivos_no_cuentan_como_sitio(): void
    {
        $this->release();
        $this->book($this->user(), $this->p1);
        $this->p2->update(['active' => false]);
        $this->book($this->otro, $this->fijo);
        $this->assertSame(1, Booking::where('desk_id', $this->fijo->id)->count());
    }

    public function test_la_liberacion_es_puesto_a_puesto(): void
    {
        $fijo2 = Desk::create(['floor_plan_id' => $this->plan->id, 'code' => '2', 'type' => 'fijo', 'profile_id' => $this->bbdd->id]);
        Carbon::setTestNow(Carbon::parse('2026-12-03 10:00', 'Europe/Madrid'));
        $this->svc->book($this->miembro, $fijo2, $this->day, 7, 9);   // el 002 tiene una reserva del perfil
        Carbon::setTestNow(Carbon::parse('2026-12-03 22:00', 'Europe/Madrid'));
        $this->artisan('desks:release-fixed')->assertSuccessful();
        $this->assertTrue(DeskRelease::where('desk_id', $this->fijo->id)->whereDate('date', $this->day)->exists());
        $this->assertFalse(DeskRelease::where('desk_id', $fijo2->id)->exists());
        Mail::assertQueued(FixedDesksReleasedMail::class, fn ($m) => count($m->desks) === 1 && $m->desks[0]['code'] === '1');
    }

    public function test_la_pantalla_de_qr_explica_por_que_no_se_puede(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-04 09:10', 'Europe/Madrid'));
        $this->release();
        $this->otro->forceFill(['two_factor_secret' => 'X', 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($this->otro)->withSession(['2fa_passed' => true])
            ->get('/p/'.$this->fijo->fresh()->makeVisible('qr_token')->qr_token)
            ->assertOk()->assertSee('Queda sitio en la pradera');
    }

    /* ---------- Administración: puestos de cada perfil ---------- */

    private function admin(): void
    {
        $u = User::factory()->create(['role' => User::ROLE_ADMIN, 'department_id' => $this->dep->id]);
        $u->forceFill(['two_factor_secret' => 'X', 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($u)->withSession(['2fa_passed' => true]);
    }

    public function test_el_perfil_elige_sus_puestos_y_los_desmarcados_vuelven_a_la_pradera(): void
    {
        $this->admin();
        $this->get("/admin/perfiles/{$this->bbdd->id}/edit")->assertOk()->assertSee('Puestos fijos del perfil');

        $this->put("/admin/perfiles/{$this->bbdd->id}", ['department_id' => $this->dep->id, 'code' => 'BBDD', 'name' => 'BBDD',
            'active' => '1', 'desks' => [$this->p1->id]])->assertRedirect();
        $this->assertSame('fijo', $this->p1->fresh()->type);
        $this->assertSame($this->bbdd->id, $this->p1->fresh()->profile_id);
        $this->assertSame('pradera', $this->fijo->fresh()->type);      // desmarcado
        $this->assertNull($this->fijo->fresh()->profile_id);
    }

    public function test_marcar_un_puesto_de_otro_perfil_lo_cambia_de_dueno(): void
    {
        $this->admin();
        $r = $this->post('/admin/perfiles', ['department_id' => $this->dep->id, 'code' => 'WEB', 'name' => 'Web', 'desks' => [$this->fijo->id, $this->p2->id]]);
        $r->assertRedirect();
        $web = Profile::where('code', 'WEB')->first();
        $this->assertSame($web->id, $this->fijo->fresh()->profile_id);
        $this->assertSame($web->id, $this->p2->fresh()->profile_id);
        $this->assertSame(0, $this->bbdd->desks()->count());
    }

    public function test_no_se_borra_un_perfil_con_puestos(): void
    {
        $this->admin();
        $this->miembro->update(['profile_id' => null]);
        $this->delete("/admin/perfiles/{$this->bbdd->id}")->assertSessionHasErrors('code');
        $this->assertNotNull($this->bbdd->fresh());
    }
}
