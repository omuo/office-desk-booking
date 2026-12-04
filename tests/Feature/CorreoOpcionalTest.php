<?php

namespace Tests\Feature;

use App\Mail\BookingMail;
use App\Mail\RecurrenceMail;
use App\Models\BookingHold;
use App\Models\Department;
use App\Models\Desk;
use App\Models\FloorPlan;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\NewDeviceLogin;
use App\Services\DeviceGuard;
use App\Services\IcsBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** El correo es opcional: sin correo, el usuario no recibe avisos (el correo administrativo sí recibe su copia). */
class CorreoOpcionalTest extends TestCase
{
    use RefreshDatabase;

    private Department $dep;
    private Desk $desk;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-03 10:20', 'Europe/Madrid'));
        Mail::fake();
        Setting::set('correo_admin', 'oficina@example.com');
        $this->dep = Department::create(['code' => 'PRO', 'name' => 'Programación']);
        $plan = FloorPlan::create(['name' => 'Planta', 'image_path' => 'plans/x.png', 'active' => true]);
        $this->desk = Desk::create(['floor_plan_id' => $plan->id, 'code' => '3B']);
    }

    private function login(User $u): void
    {
        $u->forceFill(['two_factor_secret' => 'X', 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($u)->withSession(['2fa_passed' => true]);
    }

    public function test_el_admin_crea_usuarios_sin_correo(): void
    {
        $this->login(User::factory()->create(['role' => User::ROLE_ADMIN, 'department_id' => $this->dep->id]));
        $this->post('/admin/usuarios', ['username' => 'sincorreo', 'email' => '', 'role' => 'user', 'department_id' => $this->dep->id])->assertSessionHasNoErrors();
        $this->post('/admin/usuarios', ['username' => 'otrosin', 'role' => 'user', 'department_id' => $this->dep->id])->assertSessionHasNoErrors();
        $this->assertNull(User::where('username', 'sincorreo')->value('email'));
        $this->assertSame(2, User::whereNull('email')->count(), 'Varios usuarios pueden no tener correo');
        $this->get('/admin/usuarios')->assertOk()->assertSee('Sin correo');
        // Si se indica, sigue siendo único y válido
        $this->post('/admin/usuarios', ['username' => 'malo', 'email' => 'no-es-correo', 'role' => 'user', 'department_id' => $this->dep->id])->assertSessionHasErrors('email');
    }

    public function test_sin_correo_la_reserva_no_le_avisa_y_el_admin_recibe_su_copia(): void
    {
        $u = User::factory()->create(['username' => 'sincorreo', 'email' => null, 'department_id' => $this->dep->id]);
        $this->login($u);
        $this->post('/reservas/pre', ['desk_id' => $this->desk->id, 'fecha' => '2026-12-04', 'desde' => 7, 'hasta' => 15]);
        $this->post('/reservas/confirmar/'.BookingHold::first()->token)->assertSessionHas('status');

        Mail::assertQueued(BookingMail::class, 1);
        Mail::assertQueued(BookingMail::class, fn (BookingMail $m) => $m->hasTo('oficina@example.com') && ! $m->ccAdmin && $m->envelope()->cc === []);
        $this->get('/cuenta')->assertOk()->assertSee('Sin correo');

        $ics = app(IcsBuilder::class)->build(\App\Models\Booking::first(), 'REQUEST');
        $this->assertStringNotContainsString('ATTENDEE', $ics);
    }

    public function test_con_correo_sigue_igual(): void
    {
        $u = User::factory()->create(['email' => 'mruiz@example.com', 'department_id' => $this->dep->id]);
        $this->login($u);
        $this->post('/reservas/pre', ['desk_id' => $this->desk->id, 'fecha' => '2026-12-04', 'desde' => 7, 'hasta' => 15]);
        $this->post('/reservas/confirmar/'.BookingHold::first()->token);
        Mail::assertQueued(BookingMail::class, fn (BookingMail $m) => $m->hasTo('mruiz@example.com') && $m->ccAdmin);
    }

    public function test_sin_correo_no_hay_aviso_de_dispositivo_nuevo(): void
    {
        Notification::fake();
        $u = User::factory()->create(['email' => null, 'department_id' => $this->dep->id]);
        $u->devices()->create(['token_hash' => hash('sha256', 'conocido'), 'last_seen_at' => now()]);
        app(DeviceGuard::class)->register($u, request());
        Notification::assertNothingSent();
    }
}
