<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Plano con puestos rectangulares:
 * - cada puesto tiene un código alfanumérico (1A, 13C…) en lugar de un número; "number" queda como clave de orden;
 * - los puestos son rectángulos: centro (pos_x, pos_y) y tamaño (width, height), todo en % del plano;
 * - cada perfil tiene un color, que se pinta como franja en sus puestos fijos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('desks', function (Blueprint $t) {
            $t->string('code', 8)->nullable()->after('number');
            $t->decimal('width', 6, 3)->default(3.4)->after('pos_y');
            $t->decimal('height', 6, 3)->default(10)->after('width');
        });
        DB::table('desks')->update(['code' => DB::raw("LPAD(number, 3, '0')")]);
        Schema::table('desks', function (Blueprint $t) {
            $t->string('code', 8)->nullable(false)->change();
            $t->unique(['floor_plan_id', 'code']);
            $t->index(['floor_plan_id', 'number']);
        });
        Schema::table('desks', fn (Blueprint $t) => $t->dropUnique(['floor_plan_id', 'number']));

        Schema::table('profiles', fn (Blueprint $t) => $t->string('color', 7)->nullable()->after('name'));
    }

    public function down(): void
    {
        Schema::table('profiles', fn (Blueprint $t) => $t->dropColumn('color'));
        Schema::table('desks', function (Blueprint $t) {
            $t->unique(['floor_plan_id', 'number']);
        });
        Schema::table('desks', function (Blueprint $t) {
            $t->dropUnique(['floor_plan_id', 'code']);
            $t->dropIndex(['floor_plan_id', 'number']);
            $t->dropColumn(['code', 'width', 'height']);
        });
    }
};
