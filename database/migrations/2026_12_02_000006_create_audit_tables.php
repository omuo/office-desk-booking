<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->dateTime('ts_utc', 6)->index();
            $table->dateTime('ts_local', 6);
            $table->unsignedBigInteger('user_id')->nullable()->index(); // sin FK: el registro sobrevive al borrado del usuario
            $table->string('username', 60)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->string('action', 60)->index();
            $table->string('entity_type', 40)->nullable();
            $table->string('entity_id', 40)->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('result', 10)->default('ok');
            $table->char('prev_hash', 64);
            $table->char('hash', 64)->unique();
        });

        // Cabeza de la cadena: una sola fila que se bloquea para serializar escrituras concurrentes.
        Schema::create('audit_chain', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->char('last_hash', 64);
            $table->unsignedBigInteger('last_id')->default(0);
        });
        DB::table('audit_chain')->insert(['id' => 1, 'last_hash' => str_repeat('0', 64), 'last_id' => 0]);
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_chain');
        Schema::dropIfExists('audit_logs');
    }
};
