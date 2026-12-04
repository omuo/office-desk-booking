<?php

namespace Tests\Feature;

use App\Mail\BookingMail;
use App\Models\Booking;
use App\Models\Department;
use App\Models\Desk;
use App\Models\FloorPlan;
use App\Models\User;
use App\Services\CheckIn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CheckInTest extends TestCase
{
    use RefreshDatabase;

    private User $u;
    private Desk $desk;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->at('2026-12-03 07:20');
        $dep = Department::create(['code' => 'PRO', 'name' => 'Programación']);
        $plan = FloorPlan::create(['name' => 'Planta', 'image_path' => 'plans/x.png', 'active' => true]);
        $this->desk = Desk::create(['floor_plan_id' => $plan->id, 'code' => '45']);
        $this->u = $this->login(User::factory()->create(['username' => 'mruiz', 'department_id' => $dep->id]));
    }

    private function at(string $t): void { Carbon::setTestNow(Carbon::parse($t, 'Europe/Madrid')); }

    private function login(User $u): User
    {
        $u->forceFill(['two_factor_secret' => 'X', 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($u)->withSession(['2fa_passed' => true]);

        return $u;
    }

    private function booking(int $s = 7, int $e = 15, ?User $u = null, ?string $created = null): Booking
    {
        $b = Booking::create(['desk_id' => $this->desk->id, 'user_id' => ($u ?? $this->u)->id, 'date' => '2026-12-03', 'start_hour' => $s, 'end_hour' => $e]);
        if ($created) {
            $b->forceFill(['created_at' => Carbon::parse($created, 'Europe/Madrid')])->save();
        }

        return $b->fresh();
    }

    private function url(string $suffix = ''): string { return '/p/'.$this->desk->qr_token.$suffix; }

    public function test_el_qr_exige_sesion_y_vuelve_al_puesto_tras_entrar(): void
    {
        $this->post('/logout');
        $this->get($this->url())->assertRedirect('/login');
        $this->assertStringEndsWith($this->url(), session('url.intended'));
    }

    public function test_un_qr_inventado_da_404(): void
    {
        $this->get('/p/'.str_repeat('a', 32))->assertNotFound();
    }

    public function test_check_in_de_mi_reserva(): void
    {
        $b = $this->booking(7, 15, created: '2026-12-02 18:00');
        $this->get($this->url())->assertOk()->assertSee('Hacer check-in')->assertSee('08:00');
        $this->post($this->url('/checkin'))->assertSessionHas('status');
        $this->assertNotNull($b->fresh()->checked_in_at);
        $this->get($this->url())->assertSee('Check-in hecho');
    }

    public function test_check_in_permitido_15_minutos_antes_pero_no_antes(): void
    {
        $this->booking(9, 15, created: '2026-12-02 18:00');
        $this->at('2026-12-03 08:40');
        $this->post($this->url('/checkin'))->assertSessionHas('error');
        $this->at('2026-12-03 08:46');
        $this->post($this->url('/checkin'))->assertSessionHas('status');
    }

    public function test_sin_check_in_se_libera_al_pasar_el_margen_y_avisa(): void
    {
        $b = $this->booking(7, 15, created: '2026-12-02 18:00');
        $svc = app(CheckIn::class);
        $this->at('2026-12-03 07:59');
        $this->assertSame(0, $svc->releaseNoShows());
        $this->at('2026-12-03 08:00');
        $this->assertSame(1, $svc->releaseNoShows());
        $this->assertSame(Booking::RELEASED, $b->fresh()->status);
        Mail::assertQueued(BookingMail::class, fn ($m) => $m->kind === 'released');
    }

    public function test_con_check_in_no_se_libera(): void
    {
        $b = $this->booking(7, 15, created: '2026-12-02 18:00');
        app(CheckIn::class)->checkIn($b);
        $this->at('2026-12-03 12:00');
        $this->assertSame(0, app(CheckIn::class)->releaseNoShows());
        $this->assertSame(Booking::CONFIRMED, $b->fresh()->status);
    }

    public function test_reserva_hecha_ya_empezada_tiene_su_margen_completo(): void
    {
        $b = $this->booking(10, 15, created: '2026-12-03 10:50');   // reservada a las 10:50 para las 10
        $this->at('2026-12-03 11:10');
        $this->assertSame(0, app(CheckIn::class)->releaseNoShows());
        $this->at('2026-12-03 11:51');
        $this->assertSame(1, app(CheckIn::class)->releaseNoShows());
    }

    public function test_reservar_ahora_desde_el_qr_hasta_la_siguiente_reserva(): void
    {
        $otro = User::factory()->create(['department_id' => $this->u->department_id]);
        $this->booking(12, 15, $otro);
        $this->at('2026-12-03 09:30');
        $this->get($this->url())->assertSee('Libre ahora')->assertSee('09:00 a 12:00');
        $this->post($this->url('/reservar'))->assertSessionHas('status');
        $mine = Booking::where('user_id', $this->u->id)->first();
        $this->assertSame([9, 12], [$mine->start_hour, $mine->end_hour]);
        $this->assertNotNull($mine->checked_in_at);
    }

    public function test_ocupado_por_otro_se_muestra_con_su_etiqueta(): void
    {
        $otro = User::factory()->create(['username' => 'jperez', 'department_id' => $this->u->department_id]);
        $this->booking(7, 15, $otro);
        $this->get($this->url())->assertSee('Ocupado ahora')->assertSee('PRO-jperez');
        $this->post($this->url('/checkin'))->assertSessionHas('error');
    }

    public function test_hoja_de_etiquetas_y_regenerar_qr(): void
    {
        $admin = $this->login(User::factory()->create(['role' => 'admin', 'department_id' => $this->u->department_id]));
        $this->get('/admin/plano/etiquetas')->assertOk()->assertSee('Pradera')->assertSee('<svg', false);
        $old = $this->desk->qr_token;
        $this->post("/admin/plano/puestos/{$this->desk->id}/qr")->assertRedirect();
        $this->assertNotSame($old, $this->desk->fresh()->qr_token);
        $this->get('/p/'.$old)->assertNotFound();
        $this->assertNotNull($admin);
    }
}
