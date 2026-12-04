<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Profile;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private Department $dep;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dep = Department::create(['code' => 'SIS', 'name' => 'Sistemas']);
    }

    private function loggedIn(string $role = User::ROLE_ADMIN, array $attrs = []): User
    {
        $u = User::factory()->create(array_merge(['role' => $role, 'department_id' => $this->dep->id], $attrs));
        $u->forceFill(['two_factor_secret' => 'X', 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($u)->withSession(['2fa_passed' => true]);

        return $u;
    }

    public function test_un_usuario_normal_no_entra_al_panel(): void
    {
        $this->loggedIn(User::ROLE_USER);
        $this->get('/admin/usuarios')->assertForbidden();
    }

    public function test_todas_las_pantallas_cargan(): void
    {
        $admin = $this->loggedIn();
        foreach (['/admin/usuarios', '/admin/usuarios/create', "/admin/usuarios/{$admin->id}/edit", '/admin/departamentos', '/admin/departamentos/create',
                  '/admin/perfiles', '/admin/perfiles/create', '/admin/parametros', '/admin/auditoria'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_alta_de_usuario_con_contrasena_provisional_y_primer_acceso(): void
    {
        $this->loggedIn();
        $r = $this->post('/admin/usuarios', ['username' => 'MRuiz', 'email' => 'MRuiz@Example.com', 'role' => 'user', 'department_id' => $this->dep->id]);
        $r->assertRedirect('/admin/usuarios');
        $prov = session('provisional');
        $this->assertSame('mruiz', $prov['username']);

        $u = User::where('username', 'mruiz')->first();
        $this->assertTrue($u->must_change_password);
        $this->assertSame('mruiz@example.com', $u->email);

        // El nuevo usuario entra con la provisional y se le obliga a cambiarla
        $this->post('/logout');
        $this->post('/login', ['username' => 'mruiz', 'password' => $prov['password']]);
        $this->get('/')->assertRedirect('/contrasena');
    }

    public function test_valida_usuario_duplicado_y_perfil_de_otro_departamento(): void
    {
        $this->loggedIn(attrs: ['username' => 'admin']);
        $otro = Department::create(['code' => 'PRO', 'name' => 'Programación']);
        $perfil = Profile::create(['department_id' => $otro->id, 'code' => 'BBDD', 'name' => 'BBDD']);

        $this->post('/admin/usuarios', ['username' => 'admin', 'email' => 'x@e.es', 'role' => 'user', 'department_id' => $this->dep->id])->assertSessionHasErrors('username');
        $this->post('/admin/usuarios', ['username' => 'nuevo', 'email' => 'n@e.es', 'role' => 'user', 'department_id' => $this->dep->id, 'profile_id' => $perfil->id])->assertSessionHasErrors('profile_id');
    }

    public function test_el_admin_no_puede_desactivarse_ni_quitarse_el_rol(): void
    {
        $admin = $this->loggedIn();
        $this->put("/admin/usuarios/{$admin->id}", ['username' => $admin->username, 'email' => $admin->email, 'role' => 'user', 'department_id' => $this->dep->id, 'active' => '1'])
            ->assertSessionHasErrors('role');
        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_desactivar_un_usuario_le_cierra_el_acceso(): void
    {
        $this->loggedIn();
        $u = User::factory()->create(['department_id' => $this->dep->id]);
        $this->put("/admin/usuarios/{$u->id}", ['username' => $u->username, 'email' => $u->email, 'role' => 'user', 'department_id' => $this->dep->id, 'active' => '0'])
            ->assertRedirect('/admin/usuarios');
        $this->assertFalse($u->fresh()->active);
    }

    public function test_restablecer_doble_factor_y_contrasena(): void
    {
        $this->loggedIn();
        $u = User::factory()->create(['department_id' => $this->dep->id]);
        $u->forceFill(['two_factor_secret' => 'ABC', 'two_factor_confirmed_at' => now()])->save();

        $this->post("/admin/usuarios/{$u->id}/doble-factor")->assertRedirect();
        $this->assertFalse($u->fresh()->hasTwoFactor());

        $this->post("/admin/usuarios/{$u->id}/contrasena")->assertSessionHas('provisional');
        $this->assertTrue($u->fresh()->must_change_password);
        $this->assertTrue(AuditLog::where('action', 'admin.2fa_reset')->exists());
        $this->assertTrue(AuditLog::where('action', 'admin.password_reset')->exists());
    }

    public function test_departamentos_codigo_editable_y_borrado_protegido(): void
    {
        $this->loggedIn();
        $this->post('/admin/departamentos', ['code' => 'pro', 'name' => 'Programación'])->assertRedirect();
        $pro = Department::where('code', 'PRO')->firstOrFail();
        $this->put("/admin/departamentos/{$pro->id}", ['code' => 'DEV', 'name' => 'Desarrollo', 'active' => '1'])->assertRedirect();
        $this->assertSame('DEV', $pro->fresh()->code);

        $this->post('/admin/departamentos', ['code' => 'P-1', 'name' => 'Mal'])->assertSessionHasErrors('code');
        $this->delete("/admin/departamentos/{$this->dep->id}")->assertSessionHasErrors('code');   // tiene al admin
        $this->delete("/admin/departamentos/{$pro->id}")->assertRedirect();
        $this->assertNull(Department::find($pro->id));
    }

    public function test_perfiles_unicos_por_departamento(): void
    {
        $this->loggedIn();
        $this->post('/admin/perfiles', ['department_id' => $this->dep->id, 'code' => 'red', 'name' => 'Redes'])->assertRedirect();
        $this->post('/admin/perfiles', ['department_id' => $this->dep->id, 'code' => 'RED', 'name' => 'Otra'])->assertSessionHasErrors('code');
        $this->assertSame('SIS-RED', Profile::first()->label);
    }

    public function test_parametros_con_validacion(): void
    {
        $this->loggedIn();
        $ok = ['horario_inicio' => 8, 'horario_fin' => 16, 'antelacion_meses' => 3, 'prereserva_minutos' => 3, 'checkin_minutos' => 60,
               'liberacion_fijos_hora' => '13:30', 'correo_admin' => 'admin@example.com', 'retencion_reservas_meses' => 6, 'retencion_auditoria_meses' => 12, 'dias_laborables' => [1, 2, 3, 4, 5]];
        $this->put('/admin/parametros', array_merge($ok, ['horario_fin' => 7]))->assertSessionHasErrors('horario_fin');
        $this->put('/admin/parametros', $ok)->assertSessionHas('status');
        $this->assertSame(16, Setting::get('horario_fin'));
        $this->assertSame('13:30', Setting::get('liberacion_fijos_hora'));
    }

    public function test_exportar_y_verificar_auditoria(): void
    {
        $this->loggedIn();
        $r = $this->get('/admin/auditoria/exportar');
        $r->assertOk()->assertDownload();
        $this->assertStringContainsString('action', $r->streamedContent());
        $this->post('/admin/auditoria/verificar')->assertSessionHas('status');
        $this->assertTrue(AuditLog::where('action', 'audit.downloaded')->exists());
    }

    public function test_el_panel_caduca_tras_15_minutos_sin_actividad(): void
    {
        $this->loggedIn();
        $this->withSession(['2fa_passed' => true, 'admin_seen' => time() - 901])->get('/admin/usuarios')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_alta_con_perfil_del_mismo_departamento_desde_el_formulario(): void
    {
        // Reproduce el fallo real: el formulario envía los identificadores como texto.
        $this->loggedIn();
        $pro = Department::create(['code' => 'PRO', 'name' => 'Programación']);
        $bbdd = Profile::create(['department_id' => $pro->id, 'code' => 'BBDD', 'name' => 'BBDD']);
        $this->post('/admin/usuarios', ['username' => 'prueba', 'email' => 'prueba@local.com', 'role' => 'user',
            'department_id' => (string) $pro->id, 'profile_id' => (string) $bbdd->id])->assertRedirect('/admin/usuarios')->assertSessionHas('provisional');
        $u = User::where('username', 'prueba')->first();
        $this->assertSame('PRO-BBDD', $u->profile->label);

        // Y editarlo también funciona
        $this->put("/admin/usuarios/{$u->id}", ['username' => 'prueba', 'email' => 'prueba@local.com', 'role' => 'user',
            'department_id' => (string) $pro->id, 'profile_id' => (string) $bbdd->id, 'active' => '1'])->assertRedirect('/admin/usuarios');
    }

    public function test_el_formulario_marca_el_departamento_de_cada_perfil(): void
    {
        $this->loggedIn();
        $pro = Department::create(['code' => 'PRO', 'name' => 'Programación']);
        $bbdd = Profile::create(['department_id' => $pro->id, 'code' => 'BBDD', 'name' => 'BBDD']);
        $this->get('/admin/usuarios/create')->assertOk()
            ->assertSee('data-depends-on="department_id"', false)
            ->assertSee('value="'.$bbdd->id.'" data-department="'.$pro->id.'"', false);
    }
}
