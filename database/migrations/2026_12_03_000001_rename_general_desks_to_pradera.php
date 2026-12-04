<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Los puestos "generales" pasan a llamarse "puestos en la pradera". La hora de liberación pasa a las 22:00. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('desks')->where('type', 'general')->update(['type' => 'pradera']);
        Schema::table('desks', fn ($t) => $t->string('type', 10)->default('pradera')->change());
        // Solo se actualiza si seguía con el valor por defecto anterior; si el admin lo había cambiado, se respeta.
        DB::table('settings')->where('key', 'liberacion_fijos_hora')->where('value', json_encode('14:00'))->delete();
        \Illuminate\Support\Facades\Cache::forget('settings.all');
    }

    public function down(): void
    {
        DB::table('desks')->where('type', 'pradera')->update(['type' => 'general']);
        Schema::table('desks', fn ($t) => $t->string('type', 10)->default('general')->change());
    }
};
