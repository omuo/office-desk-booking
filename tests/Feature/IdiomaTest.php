<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Interfaz en español e inglés · Spanish and English interface. */
class IdiomaTest extends TestCase
{
    use RefreshDatabase;

    public function test_por_defecto_en_espanol(): void
    {
        $this->get('/login')->assertOk()->assertSee('Iniciar sesión')->assertSee('lang="es"', false);
    }

    public function test_el_navegador_en_ingles_ve_la_interfaz_en_ingles(): void
    {
        $this->withHeader('Accept-Language', 'en-GB,en;q=0.9')
            ->get('/login')->assertOk()->assertSee('Sign in')->assertSee('lang="en"', false)->assertDontSee('Iniciar sesión');
    }

    public function test_el_selector_guarda_el_idioma_en_la_sesion_y_en_el_usuario(): void
    {
        $this->get('/idioma/en')->assertRedirect();
        $this->get('/login')->assertSee('Sign in');
        $this->get('/idioma/es');
        $this->get('/login')->assertSee('Iniciar sesión');
        $this->get('/idioma/fr')->assertNotFound();

        $u = User::factory()->create(['department_id' => Department::create(['code' => 'PRO', 'name' => 'Programación'])->id]);
        $this->actingAs($u)->get('/idioma/en');
        $this->assertSame('en', $u->fresh()->locale);
        $this->assertSame('en', $u->fresh()->preferredLocale());
    }

    public function test_las_traducciones_tienen_los_mismos_marcadores(): void
    {
        foreach (['en.json', 'js/en.json'] as $file) {
            foreach (json_decode(file_get_contents(lang_path($file)), true) as $es => $en) {
                preg_match_all('/:[a-z]+/', $es, $a);
                preg_match_all('/:[a-z]+/', $en, $b);
                $this->assertEqualsCanonicalizing($a[0], $b[0], "Marcadores distintos en: $es");
            }
        }
    }
}
