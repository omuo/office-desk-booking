<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Setting;
use App\Models\User;
use App\Services\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class AuditoriaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['reservas.audit_export_path' => storage_path('framework/testing/audit')]);
    }

    public function test_la_cadena_queda_integra_y_enlazada(): void
    {
        Audit::log('prueba.uno');
        Audit::log('prueba.dos');
        $logs = AuditLog::orderBy('id')->get();
        $this->assertSame(str_repeat('0', 64), $logs[0]->prev_hash);
        $this->assertSame($logs[0]->hash, $logs[1]->prev_hash);
        $this->assertNull(Audit::verify());
        $this->artisan('audit:verify')->assertSuccessful();
    }

    public function test_detecta_una_fila_modificada(): void
    {
        Audit::log('prueba.uno');
        $b = Audit::log('prueba.dos', null, null, ['x' => 1]);
        Audit::log('prueba.tres');
        DB::table('audit_logs')->where('id', $b->id)->update(['new_values' => json_encode(['x' => 2])]);
        $this->assertSame($b->id, Audit::verify());
        $this->artisan('audit:verify')->assertFailed();
    }

    public function test_detecta_una_fila_borrada(): void
    {
        Audit::log('prueba.uno');
        $b = Audit::log('prueba.dos');
        $c = Audit::log('prueba.tres');
        DB::table('audit_logs')->where('id', $b->id)->delete();
        $this->assertSame($c->id, Audit::verify());
    }

    public function test_el_modelo_no_permite_modificar_ni_borrar(): void
    {
        $l = Audit::log('prueba');
        $this->expectException(LogicException::class);
        $l->update(['action' => 'otra']);
    }

    public function test_registra_inicio_de_sesion_fallido_con_el_usuario_intentado(): void
    {
        $this->post('/login', ['username' => 'intruso', 'password' => 'x']);
        $l = AuditLog::where('action', 'auth.login_failed')->first();
        $this->assertNotNull($l);
        $this->assertSame('intruso', $l->username);
        $this->assertSame('fail', $l->result);
        $this->assertNotNull($l->ip);
    }

    public function test_registra_cambios_de_administracion_sin_datos_sensibles(): void
    {
        $d = Department::create(['code' => 'PRO', 'name' => 'Programación']);
        $d->update(['code' => 'DEV']);
        $u = User::factory()->create(['department_id' => $d->id]);
        $u->update(['password' => 'OtraClave2026x']);           // no debe dejar rastro del valor

        $upd = AuditLog::where('action', 'department.updated')->first();
        $this->assertSame(['code' => 'PRO'], $upd->old_values);
        $this->assertSame(['code' => 'DEV'], $upd->new_values);

        $created = AuditLog::where('action', 'user.created')->first();
        $this->assertArrayNotHasKey('password', $created->new_values);
        $this->assertSame(0, AuditLog::where('action', 'user.updated')->count(), 'Un cambio solo de contraseña no genera user.updated');
        $this->assertNull(Audit::verify());
    }

    public function test_registra_cambios_de_parametros(): void
    {
        Setting::set('horario_fin', 16);
        $this->assertTrue(AuditLog::where('action', 'setting.created')->exists());
    }

    public function test_exporta_el_csv_del_dia(): void
    {
        Audit::log('prueba.csv', null, null, ['nota' => 'acentos áéí']);
        $hoy = now()->format('Y-m-d');
        $this->artisan('audit:export', ['--date' => $hoy])->assertSuccessful();
        $file = config('reservas.audit_export_path')."/audit-$hoy.csv";
        $this->assertFileExists($file);
        $csv = file_get_contents($file);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('prueba.csv', $csv);
        $this->assertStringContainsString('áéí', $csv);
        $this->assertSame('600', substr(sprintf('%o', fileperms($file)), -3));
        @unlink($file);
    }

    public function test_purga_solo_lo_anterior_a_la_retencion(): void
    {
        $viejo = Audit::log('prueba.vieja');
        DB::table('audit_logs')->where('id', $viejo->id)->update(['ts_utc' => now('UTC')->subMonths(13)]);
        Audit::log('prueba.reciente');
        $this->artisan('audit:purge')->assertSuccessful();
        $this->assertFalse(AuditLog::where('action', 'prueba.vieja')->exists());
        $this->assertTrue(AuditLog::where('action', 'prueba.reciente')->exists());
    }

    public function test_las_tareas_estan_programadas(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('audit:export')->assertSuccessful();
    }
}
