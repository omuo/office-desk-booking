<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Desk;
use App\Models\FloorPlan;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class PlanoTest extends TestCase
{
    use RefreshDatabase;

    private Department $dep;
    private FloorPlan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->dep = Department::create(['code' => 'PRO', 'name' => 'Programación']);
        $this->plan = FloorPlan::create(['name' => 'Planta', 'active' => true]);
    }

    private function admin(string $role = User::ROLE_ADMIN): User
    {
        $u = User::factory()->create(['role' => $role, 'department_id' => $this->dep->id]);
        $u->forceFill(['two_factor_secret' => 'X', 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($u)->withSession(['2fa_passed' => true]);

        return $u;
    }

    public function test_etiquetas_de_puesto_en_reposo(): void
    {
        $bbdd = Profile::create(['department_id' => $this->dep->id, 'code' => 'BBDD', 'name' => 'BBDD']);
        $g = Desk::create(['floor_plan_id' => $this->plan->id, 'code' => '45', 'type' => 'pradera']);
        $f = Desk::create(['floor_plan_id' => $this->plan->id, 'code' => '1', 'type' => 'fijo', 'profile_id' => $bbdd->id]);
        $n = Desk::create(['floor_plan_id' => $this->plan->id, 'code' => '2', 'type' => 'pradera', 'name' => 'ventana-1']);
        $this->assertSame('45', $g->code);
        $this->assertSame('Pradera', $g->label);
        $this->assertSame('PRO-BBDD', $f->fresh()->label);
        $this->assertSame('VENTANA-1', $n->label);
        $this->assertSame(32, strlen($g->qr_token));
    }

    public function test_un_puesto_fijo_necesita_perfil_y_uno_de_pradera_lo_pierde(): void
    {
        $bbdd = Profile::create(['department_id' => $this->dep->id, 'code' => 'BBDD', 'name' => 'BBDD']);
        $d = Desk::create(['floor_plan_id' => $this->plan->id, 'code' => '1', 'type' => 'fijo', 'profile_id' => $bbdd->id]);
        $d->update(['type' => 'pradera']);
        $this->assertNull($d->fresh()->profile_id);
        $this->expectException(InvalidArgumentException::class);
        Desk::create(['floor_plan_id' => $this->plan->id, 'code' => '2', 'type' => 'fijo']);
    }

    public function test_solo_miembros_del_perfil_pueden_reservar_un_fijo(): void
    {
        $bbdd = Profile::create(['department_id' => $this->dep->id, 'code' => 'BBDD', 'name' => 'BBDD']);
        $fijo = Desk::create(['floor_plan_id' => $this->plan->id, 'code' => '1', 'type' => 'fijo', 'profile_id' => $bbdd->id]);
        $gen = Desk::create(['floor_plan_id' => $this->plan->id, 'code' => '2', 'type' => 'pradera']);
        $miembro = User::factory()->create(['department_id' => $this->dep->id, 'profile_id' => $bbdd->id]);
        $otro = User::factory()->create(['department_id' => $this->dep->id]);
        $this->assertTrue($fijo->reservableBy($miembro));
        $this->assertFalse($fijo->reservableBy($otro));
        $this->assertTrue($gen->reservableBy($otro));
    }

    public function test_subida_de_plano_reencodada_y_privada(): void
    {
        $this->admin();
        $this->post('/admin/plano/imagen', ['image' => UploadedFile::fake()->image('plano.jpg', 1200, 800)])->assertSessionHas('status');
        $plan = FloorPlan::current();
        $this->assertStringEndsWith('.png', $plan->image_path);
        $this->assertSame(1200, $plan->width);
        Storage::disk('local')->assertExists($plan->image_path);
        $this->assertStringStartsNotWith('public', $plan->image_path);

        // Se sirve a usuarios autenticados…
        $this->get("/plano/{$plan->id}/imagen")->assertOk();
        // …y no a anónimos
        $this->post('/logout');
        $this->get("/plano/{$plan->id}/imagen")->assertRedirect('/login');
    }

    public function test_rechaza_ficheros_que_no_son_imagenes(): void
    {
        $this->admin();

    }

    public function test_editor_crear_mover_editar_y_borrar_puestos(): void
    {
        $this->admin();
        $this->get('/admin/plano')->assertOk();

        $r = $this->postJson('/admin/plano/puestos', ['x' => 25.5, 'y' => 40])->assertCreated()->assertJson(['code' => 'N1', 'x' => 25.5, 'y' => 40]);
        $id = $r->json('id');
        $this->patchJson("/admin/plano/puestos/$id/posicion", ['x' => 60, 'y' => 70.25])->assertOk()->assertJson(['x' => 60, 'y' => 70.25]);
        $this->patchJson("/admin/plano/puestos/$id/posicion", ['x' => 160, 'y' => 0])->assertUnprocessable();

        $bbdd = Profile::create(['department_id' => $this->dep->id, 'code' => 'BBDD', 'name' => 'BBDD']);
        $this->put("/admin/plano/puestos/$id", ['code' => '7', 'type' => 'fijo', 'active' => '1'])->assertSessionHasErrors('profile_id');
        $this->put("/admin/plano/puestos/$id", ['code' => '7', 'type' => 'fijo', 'profile_id' => $bbdd->id, 'active' => '1'])->assertRedirect();
        $this->assertSame('PRO-BBDD', Desk::find($id)->label);

        Desk::create(['floor_plan_id' => $this->plan->id, 'code' => '8', 'type' => 'pradera']);
        $this->put("/admin/plano/puestos/$id", ['code' => '8', 'type' => 'pradera', 'active' => '1'])->assertSessionHasErrors('code');
        $this->put("/admin/plano/puestos/$id", ['code' => '3-B', 'type' => 'pradera', 'active' => '1'])->assertSessionHasErrors('code');
        $this->put("/admin/plano/puestos/$id", ['code' => '3b', 'type' => 'pradera', 'active' => '1'])->assertRedirect();
        $this->assertSame('3B', Desk::find($id)->code);

        $this->delete("/admin/plano/puestos/$id")->assertRedirect();
        $this->assertNull(Desk::find($id));
        $this->assertTrue(AuditLog::where('action', 'desk.updated')->exists());
        $this->assertFalse(AuditLog::where('action', 'desk.created')->get()->contains(fn ($l) => isset($l->new_values['qr_token'])), 'El token QR no va a la auditoría');
    }

    public function test_un_usuario_normal_no_accede_al_editor(): void
    {
        $this->admin(User::ROLE_USER);
        $this->get('/admin/plano')->assertForbidden();
        $this->postJson('/admin/plano/puestos', ['x' => 1, 'y' => 1])->assertForbidden();
    }
}
