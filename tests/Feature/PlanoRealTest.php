<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Department;
use App\Models\Desk;
use App\Models\FloorPlan;
use App\Models\Profile;
use App\Models\User;
use App\Services\Availability;
use App\Services\PlanImporter;
use App\Services\SvgSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/** Plano: fondo SVG saneado, puestos con código alfanumérico y franja de color por perfil. */
class PlanoRealTest extends TestCase
{
    use RefreshDatabase;

    private Department $dep;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Carbon::setTestNow(Carbon::parse('2026-12-03 10:00', 'Europe/Madrid'));
        $this->dep = Department::create(['code' => 'PRO', 'name' => 'Programación']);
    }

    private function admin(): User
    {
        $u = User::factory()->create(['role' => User::ROLE_ADMIN, 'department_id' => $this->dep->id]);
        $u->forceFill(['two_factor_secret' => 'X', 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($u)->withSession(['2fa_passed' => true]);

        return $u;
    }

    /* ---------- Saneado del SVG ---------- */

    public function test_el_svg_se_limpia_de_codigo_y_enlaces(): void
    {
        $dirty = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 200 100" onload="alert(1)">'
            .'<style>.hdr{fill:#333} @import url(http://x/y.css);</style>'
            .'<script>alert(1)</script><rect class="hdr pared" x="1" y="2" width="3" height="4" onclick="alert(2)" fill="url(#g)"/>'
            .'<a href="javascript:alert(3)"><text x="5" y="6">enlace</text></a>'
            .'<image href="http://evil/x.png" width="10" height="10"/><foreignObject><div>x</div></foreignObject>'
            .'<use href="#r"/><text x="1" y="1" style="fill:red" data-short="Entrada" data-x="&lt;b&gt;">Hola</text></svg>';
        $c = SvgSanitizer::clean($dirty);

        $this->assertSame([200, 100], [$c['width'], $c['height']]);
        foreach (['script', 'onload', 'onclick', 'javascript', 'image', 'foreignObject', 'href', '<use', '<a', '@import', 'style="'] as $bad) {
            $this->assertStringNotContainsStringIgnoringCase($bad, $c['svg'], "Debe quitar: $bad");
        }
        $this->assertStringContainsString('class="pf-hdr pf-pared"', $c['svg']);
        $this->assertStringContainsString('fill="url(#pf-g)"', $c['svg']);
        $this->assertStringContainsString('data-short="Entrada"', $c['svg']);
        $this->assertStringNotContainsString('data-x', $c['svg']);
        $this->assertStringNotContainsString('xmlns=""', $c['svg']);
        $this->assertStringContainsString('Hola', $c['svg']);
        $this->assertStringNotContainsString('<style', $c['svg'], 'Un <style> con @import se descarta entero');
    }

    public function test_el_svg_conserva_estilos_internos_con_prefijo(): void
    {
        $c = SvgSanitizer::clean('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><style>.hdr{font:500 15px sans-serif;fill:#5F5E5A}</style><text class="hdr" x="1" y="1">A</text></svg>');
        $this->assertStringContainsString('.pf-hdr{font:500 15px sans-serif;fill:#5F5E5A}', $c['svg']);
    }

    public function test_rechaza_svg_con_entidades_o_sin_medidas(): void
    {
        foreach ([
            '<?xml version="1.0"?><!DOCTYPE svg [<!ENTITY x SYSTEM "file:///etc/passwd">]><svg viewBox="0 0 1 1">&x;</svg>',
            '<svg xmlns="http://www.w3.org/2000/svg"><rect/></svg>',
            '<html><body>no</body></html>',
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="10 10 100 100"/>',
        ] as $bad) {
            try {
                SvgSanitizer::clean($bad);
                $this->fail('Debería rechazarse: '.$bad);
            } catch (RuntimeException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    /* ---------- Carga del plano de ejemplo ---------- */

    public function test_carga_el_plano_de_ejemplo(): void
    {
        $this->artisan('plan:import')->assertSuccessful();
        $plan = FloorPlan::current();
        $this->assertTrue($plan->isSvg());
        $this->assertSame([902, 382], [$plan->width, $plan->height]);
        $this->assertSame(24, $plan->desks()->count());
        $this->assertSame(24, $plan->desks()->where('type', Desk::PRADERA)->count());

        $codes = $plan->desks()->pluck('code')->all();
        $this->assertSame(['1A', '1B', '1C', '1D', '2A'], array_slice($codes, 0, 5));
        $this->assertSame(['6A', '6B', '6C', '6D'], array_slice($codes, -4));
        $this->assertNotContains('7A', $codes);

        // 1A: x=150, y=123, 30×38 en un plano de 902×382 → centro y tamaño en %
        $d = $plan->desks()->where('code', '1A')->first();
        $this->assertEqualsWithDelta(18.293, $d->pos_x, 0.001);
        $this->assertEqualsWithDelta(37.173, $d->pos_y, 0.001);
        $this->assertEqualsWithDelta(3.326, $d->width, 0.001);
        $this->assertEqualsWithDelta(9.948, $d->height, 0.001);
        $this->assertSame(1, $d->column);
        $this->assertStringContainsString('pf-badge-g', $plan->svgInner());
        $this->assertStringNotContainsString('<svg', $plan->svgInner());
    }

    public function test_reimportar_conserva_reservas_y_qr_y_prune_quita_lo_sobrante(): void
    {
        $this->artisan('plan:import')->assertSuccessful();
        $plan = FloorPlan::current();
        $d = $plan->desks()->where('code', '3B')->first();
        $token = $d->qr_token;
        $extraLibre = Desk::create(['floor_plan_id' => $plan->id, 'code' => '99']);
        $extraConReservas = Desk::create(['floor_plan_id' => $plan->id, 'code' => '98']);
        Booking::create(['desk_id' => $extraConReservas->id, 'user_id' => User::factory()->create(['department_id' => $this->dep->id])->id,
            'date' => '2026-12-04', 'start_hour' => 7, 'end_hour' => 15]);

        $csv = "codigo;x;y;w;h\n3B;100;100;30;38\n";
        $s = app(PlanImporter::class)->desks($plan, $csv, prune: true);

        $this->assertSame(['created' => 0, 'updated' => 1, 'removed' => 24, 'deactivated' => 1], $s);
        $d->refresh();
        $this->assertSame($token, $d->qr_token);
        $this->assertEqualsWithDelta((100 + 15) / 902 * 100, $d->pos_x, 0.001);
        $this->assertNull(Desk::find($extraLibre->id));
        $this->assertFalse($extraConReservas->fresh()->active);
    }

    public function test_el_csv_puede_asignar_perfiles_y_valida_errores_sin_cambios_a_medias(): void
    {
        $this->artisan('plan:import')->assertSuccessful();
        $plan = FloorPlan::current();
        $bbdd = Profile::create(['department_id' => $this->dep->id, 'code' => 'BBDD', 'name' => 'BBDD']);
        $imp = app(PlanImporter::class);

        $imp->desks($plan, "codigo,x,y,w,h,perfil\n1A,66.7,123,30,38,PRO-BBDD\n1B,66.7,166.5,30,38,\n");
        $this->assertSame($bbdd->id, $plan->desks()->where('code', '1A')->value('profile_id'));
        $this->assertSame(Desk::PRADERA, $plan->desks()->where('code', '1B')->value('type'));

        foreach ([
            "codigo;x;y;w;h\n2A;1;1;1;1\n2A;1;1;1;1" => 'repetido',
            "codigo;x;y\n2A;1;1" => 'falta la columna',
            "codigo;x;y;w;h;perfil\n2A;5;5;5;5;NOEXISTE" => 'no existe el perfil',
            "codigo;x;y;w;h\n2-A;1;1;1;1" => 'no válido',
            "codigo;x;y;w;h\n2A;uno;1;1;1" => 'numérico',
        ] as $csv => $msg) {
            try {
                $imp->desks($plan, $csv);
                $this->fail("Debería fallar: $msg");
            } catch (RuntimeException $e) {
                $this->assertStringContainsString($msg, $e->getMessage());
            }
        }
        // El primer error del lote no deja cambios a medias
        $this->assertEqualsWithDelta((180 + 15) / 902 * 100, $plan->desks()->where('code', '2A')->value('pos_x'), 0.001);
    }

    public function test_el_admin_sube_fondo_svg_e_importa_csv(): void
    {
        $this->admin();
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 200"><script>alert(1)</script><rect class="muro" width="400" height="200" fill="#eee"/></svg>';
        $this->post('/admin/plano/imagen', ['image' => UploadedFile::fake()->createWithContent('plano.svg', $svg)])->assertSessionHas('status');
        $plan = FloorPlan::current();
        $this->assertSame([400, 200], [$plan->width, $plan->height]);

        $this->post('/admin/plano/puestos/importar', ['csv' => UploadedFile::fake()->createWithContent('p.csv', "codigo;x;y;w;h\n1A;10;10;20;30\n1B;10;50;20;30\n")])
            ->assertSessionHas('status');
        $this->assertSame(['1A', '1B'], $plan->desks()->pluck('code')->all());
        $this->post('/admin/plano/puestos/importar', ['csv' => UploadedFile::fake()->createWithContent('p.csv', "codigo;x\n1A;10")])->assertSessionHasErrors('csv');

        // La página del editor incrusta el fondo limpio, sin el script
        $html = $this->get('/admin/plano')->assertOk()->getContent();
        $this->assertStringContainsString('class="pf-muro"', $html);
        $this->assertStringNotContainsString('alert(1)', $html);
        // Servido aparte, con una política que impide ejecutar nada
        $r = $this->get("/plano/{$plan->id}/imagen")->assertOk();
        $this->assertStringContainsString('sandbox', $r->headers->get('Content-Security-Policy'));
    }

    /* ---------- Códigos, orden y colores ---------- */

    public function test_orden_natural_de_codigos_y_etiquetas_por_columnas(): void
    {
        $plan = FloorPlan::create(['name' => 'P', 'active' => true]);
        foreach (['10A', '2B', '2A', '1C', 'N1'] as $c) {
            Desk::create(['floor_plan_id' => $plan->id, 'code' => $c]);
        }
        $this->assertSame(['1C', '2A', '2B', '10A', 'N1'], $plan->desks()->pluck('code')->all());
        $this->assertSame(1003, Desk::sortKey('10C'));

        $this->admin();
        $html = $this->get('/admin/plano/etiquetas?desde=2&hasta=2')->assertOk()->getContent();
        $this->assertStringContainsString('2A', $html);
        $this->assertStringContainsString('2B', $html);
        $this->assertStringNotContainsString('>10A<', $html);
    }

    public function test_color_de_perfil_en_el_plano_y_en_la_etiqueta(): void
    {
        $this->artisan('plan:import')->assertSuccessful();
        $plan = FloorPlan::current();
        $this->admin();
        $this->get('/admin/perfiles/create')->assertOk()->assertSee('Color de la franja');
        $this->post('/admin/perfiles', ['department_id' => $this->dep->id, 'code' => 'BBDD', 'name' => 'BBDD', 'color' => '#00FF00'])->assertSessionHasErrors('color');
        $d1A = $plan->desks()->where('code', '1A')->first();
        $this->post('/admin/perfiles', ['department_id' => $this->dep->id, 'code' => 'BBDD', 'name' => 'BBDD', 'color' => '#DB2777', 'desks' => [$d1A->id]])->assertRedirect();
        $this->assertSame('#DB2777', Profile::where('code', 'BBDD')->value('color'));
        $this->assertSame('#7C3AED', Profile::nextColor());

        $u = User::factory()->create(['department_id' => $this->dep->id]);
        $st = collect(app(Availability::class)->forWindow($plan, $u, '2026-12-04', 7, 15))->keyBy('code');
        $this->assertSame('#DB2777', $st['1A']['color']);
        $this->assertSame('PRO-BBDD', $st['1A']['profile']);
        $this->assertNull($st['1B']['color']);
        $this->assertEqualsWithDelta(3.326, $st['1A']['w'], 0.001);

        $this->get('/admin/plano/etiquetas')->assertOk()->assertSee('PRO-BBDD')->assertSee('#DB2777');
    }

    public function test_la_pantalla_de_reserva_pinta_el_plano_svg(): void
    {
        $this->artisan('plan:import')->assertSuccessful();
        $u = User::factory()->create(['department_id' => $this->dep->id]);
        $u->forceFill(['two_factor_secret' => 'X', 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($u)->withSession(['2fa_passed' => true])
            ->get('/?fecha=2026-12-04')->assertOk()
            ->assertSee('data-w="902"', false)->assertSee('pf-badge-g', false)->assertSee('Girar plano')->assertSee('de 24');
    }
}
