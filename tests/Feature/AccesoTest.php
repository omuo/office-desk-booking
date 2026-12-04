<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\NewDeviceLogin;
use App\Notifications\ResetPasswordNotification;
use App\Services\TwoFactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AccesoTest extends TestCase
{
    use RefreshDatabase;

    private function userWith2fa(array $attrs = []): array
    {
        $secret = (new Google2FA)->generateSecretKey(32);
        [$plain, $hashes] = app(TwoFactor::class)->generateRecoveryCodes();
        $u = User::factory()->create(array_merge(['username' => 'mruiz'], $attrs));
        $u->forceFill(['two_factor_secret' => $secret, 'two_factor_recovery_codes' => $hashes, 'two_factor_confirmed_at' => now()])->save();

        return [$u->fresh(), $secret, $plain];
    }

    private function code(string $secret): string
    {
        return (new Google2FA)->getCurrentOtp($secret);
    }

    public function test_la_aplicacion_exige_iniciar_sesion(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_credenciales_incorrectas_no_revelan_si_el_usuario_existe(): void
    {
        User::factory()->create(['username' => 'mruiz']);
        $r1 = $this->post('/login', ['username' => 'mruiz', 'password' => 'mala']);
        $r2 = $this->post('/login', ['username' => 'noexiste', 'password' => 'mala']);
        $r1->assertSessionHasErrors(['username' => 'Usuario o contraseña incorrectos.']);
        $r2->assertSessionHasErrors(['username' => 'Usuario o contraseña incorrectos.']);
        $this->assertGuest();
    }

    public function test_usuario_desactivado_no_puede_entrar(): void
    {
        User::factory()->create(['username' => 'mruiz', 'active' => false]);
        $this->post('/login', ['username' => 'mruiz', 'password' => 'password'])->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_bloqueo_tras_cinco_intentos_fallidos(): void
    {
        User::factory()->create(['username' => 'mruiz']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['username' => 'mruiz', 'password' => 'mala']);
        }
        // Incluso con la contraseña buena, queda bloqueado
        $this->post('/login', ['username' => 'mruiz', 'password' => 'password'])
            ->assertSessionHasErrors(['username']);
        $this->assertStringContainsString('Demasiados intentos', session('errors')->first('username'));
        $this->assertGuest();
    }

    public function test_contrasena_correcta_sin_codigo_no_da_acceso(): void
    {
        [$u] = $this->userWith2fa();
        $this->post('/login', ['username' => 'mruiz', 'password' => 'password'])->assertRedirect('/');
        $this->get('/')->assertRedirect('/verificacion');
    }

    public function test_flujo_completo_con_codigo_de_la_app(): void
    {
        Notification::fake();
        [$u, $secret] = $this->userWith2fa();
        $this->post('/login', ['username' => 'mruiz', 'password' => 'password']);
        $this->post('/verificacion', ['code' => $this->code($secret)])->assertRedirect('/');
        $this->get('/')->assertOk()->assertSee('Todo el día');
        $this->assertNotNull($u->fresh()->last_login_at);
    }

    public function test_codigo_incorrecto_y_reutilizacion_rechazados(): void
    {
        [$u, $secret] = $this->userWith2fa();
        $this->post('/login', ['username' => 'mruiz', 'password' => 'password']);
        $this->post('/verificacion', ['code' => '000000'])->assertSessionHasErrors('code');

        $code = $this->code($secret);
        $this->post('/verificacion', ['code' => $code])->assertRedirect('/');
        // Nueva sesión: el mismo código ya no sirve
        $this->post('/logout');
        $this->post('/login', ['username' => 'mruiz', 'password' => 'password']);
        $this->post('/verificacion', ['code' => $code])->assertSessionHasErrors('code');
    }

    public function test_codigo_de_recuperacion_de_un_solo_uso(): void
    {
        [$u, $secret, $codes] = $this->userWith2fa();
        $this->post('/login', ['username' => 'mruiz', 'password' => 'password']);
        $this->post('/verificacion', ['recovery_code' => strtolower($codes[0])])->assertRedirect('/')->assertSessionHas('warning');
        $this->assertCount(7, $u->fresh()->two_factor_recovery_codes);

        $this->post('/logout');
        $this->post('/login', ['username' => 'mruiz', 'password' => 'password']);
        $this->post('/verificacion', ['recovery_code' => $codes[0]])->assertSessionHasErrors('code');
    }

    public function test_primer_acceso_obliga_a_cambiar_contrasena_y_activar_2fa(): void
    {
        User::factory()->create(['username' => 'nuevo', 'password' => 'Provisional123', 'must_change_password' => true]);
        $this->post('/login', ['username' => 'nuevo', 'password' => 'Provisional123']);
        $this->get('/')->assertRedirect('/contrasena');

        $this->post('/contrasena', ['current_password' => 'Provisional123', 'password' => 'corta', 'password_confirmation' => 'corta'])
            ->assertSessionHasErrors('password');
        $this->post('/contrasena', ['current_password' => 'Provisional123', 'password' => 'NuevaClave2026x', 'password_confirmation' => 'NuevaClave2026x'])
            ->assertRedirect('/');
        $this->get('/')->assertRedirect('/doble-factor');

        $this->get('/doble-factor')->assertOk()->assertSee('<svg', false);
        $secret = session('tfa_setup_secret');
        $this->post('/doble-factor', ['code' => '123456'])->assertSessionHasErrors('code');
        $this->post('/doble-factor', ['code' => $this->code($secret)])->assertRedirect('/doble-factor/codigos');
        $this->get('/doble-factor/codigos')->assertOk()->assertSee('No se volverán a mostrar');

        $u = User::where('username', 'nuevo')->first();
        $this->assertTrue($u->hasTwoFactor());
        $this->assertNotEquals($secret, $u->getRawOriginal('two_factor_secret'), 'El secreto debe guardarse cifrado');
        $this->get('/')->assertOk();
    }

    public function test_recuperar_contrasena_no_revela_cuentas_y_mantiene_2fa(): void
    {
        Notification::fake();
        [$u, $secret] = $this->userWith2fa(['email' => 'mruiz@example.com']);

        $this->post('/recuperar', ['email' => 'noexiste@example.com'])->assertSessionHas('status');
        $this->post('/recuperar', ['email' => 'mruiz@example.com'])->assertSessionHas('status');
        Notification::assertSentTo($u, ResetPasswordNotification::class);

        $token = Password::createToken($u);
        $this->post('/restablecer', ['token' => $token, 'email' => 'mruiz@example.com', 'password' => 'OtraClave2026xy', 'password_confirmation' => 'OtraClave2026xy'])
            ->assertRedirect('/login');

        $this->post('/login', ['username' => 'mruiz', 'password' => 'OtraClave2026xy']);
        $this->get('/')->assertRedirect('/verificacion');  // el doble factor sigue exigiéndose
    }

    public function test_aviso_por_correo_al_entrar_desde_dispositivo_nuevo(): void
    {
        Notification::fake();
        [$u, $secret] = $this->userWith2fa();
        $u->devices()->create(['token_hash' => hash('sha256', 'conocido'), 'last_seen_at' => now()]);

        $this->post('/login', ['username' => 'mruiz', 'password' => 'password']);
        $this->post('/verificacion', ['code' => $this->code($secret)]);
        Notification::assertSentTo($u, NewDeviceLogin::class);
    }

    public function test_cabeceras_de_seguridad(): void
    {
        $this->get('/login')->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy');
    }
}
