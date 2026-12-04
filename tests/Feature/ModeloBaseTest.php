<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Profile;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ModeloBaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_codigo_de_departamento_se_normaliza_a_mayusculas(): void
    {
        $d = Department::create(['code' => ' pro ', 'name' => 'Programación']);
        $this->assertSame('PRO', $d->fresh()->code);
    }

    public function test_el_codigo_de_departamento_es_unico(): void
    {
        Department::create(['code' => 'PRO', 'name' => 'A']);
        $this->expectException(QueryException::class);
        Department::create(['code' => 'pro', 'name' => 'B']);
    }

    public function test_rechaza_codigos_no_validos(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Department::create(['code' => 'P-1', 'name' => 'Mal']);
    }

    public function test_etiqueta_del_perfil_en_reposo(): void
    {
        $d = Department::create(['code' => 'PRO', 'name' => 'Programación']);
        $p = Profile::create(['department_id' => $d->id, 'code' => 'bbdd', 'name' => 'BBDD']);
        $this->assertSame('PRO-BBDD', $p->label);
    }

    public function test_etiqueta_del_usuario_y_cambio_de_codigo_de_departamento(): void
    {
        $d = Department::create(['code' => 'PRO', 'name' => 'Programación']);
        $u = User::factory()->create(['username' => 'MRuiz', 'department_id' => $d->id]);
        $this->assertSame('PRO-mruiz', $u->desk_label);

        $d->update(['code' => 'DEV']);              // flexibilidad pedida: el código se cambia en administración
        $this->assertSame('DEV-mruiz', $u->fresh()->desk_label);
    }

    public function test_el_perfil_debe_ser_del_mismo_departamento(): void
    {
        $pro = Department::create(['code' => 'PRO', 'name' => 'Programación']);
        $sop = Department::create(['code' => 'SOP', 'name' => 'Soporte']);
        $bbdd = Profile::create(['department_id' => $pro->id, 'code' => 'BBDD', 'name' => 'BBDD']);

        $this->expectException(InvalidArgumentException::class);
        User::factory()->create(['department_id' => $sop->id, 'profile_id' => $bbdd->id]);
    }

    public function test_un_usuario_normal_necesita_departamento(): void
    {
        $this->expectException(InvalidArgumentException::class);
        User::factory()->create(['department_id' => null]);
    }

    public function test_no_se_puede_borrar_un_departamento_con_usuarios(): void
    {
        $d = Department::create(['code' => 'PRO', 'name' => 'Programación']);
        User::factory()->create(['department_id' => $d->id]);
        $this->expectException(QueryException::class);
        $d->delete();
    }

    public function test_parametros_por_defecto_y_sobrescritos(): void
    {
        $this->assertSame(7, Setting::get('horario_inicio'));
        $this->assertSame(15, Setting::get('horario_fin'));
        $this->assertSame(3, Setting::get('antelacion_meses'));

        Setting::set('horario_fin', 16);
        $this->assertSame(16, Setting::get('horario_fin'));
        $this->assertSame(16, Setting::allEffective()['horario_fin']);
    }
}
