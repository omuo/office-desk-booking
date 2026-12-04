<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('floor_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('image_path', 255)->nullable();   // en storage privado, nunca en public/
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('desks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('floor_plan_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('number');               // número físico (pegatina)
            $table->string('name', 30)->nullable();               // nombre lógico opcional
            $table->string('type', 10)->default('general');       // fijo | general
            $table->foreignId('profile_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('pos_x', 6, 3)->default(50);          // % sobre el ancho del plano
            $table->decimal('pos_y', 6, 3)->default(50);          // % sobre el alto del plano
            $table->boolean('active')->default(true);
            $table->char('qr_token', 32)->unique();               // para el QR de check-in
            $table->timestamps();
            $table->unique(['floor_plan_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('desks');
        Schema::dropIfExists('floor_plans');
    }
};
