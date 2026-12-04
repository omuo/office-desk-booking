<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('desk_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->unsignedTinyInteger('start_hour');   // incluida
            $table->unsignedTinyInteger('end_hour');     // excluida: 7–15 = de 07:00 a 15:00
            $table->string('status', 15)->default('confirmed'); // confirmed | cancelled | released
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->unsignedBigInteger('recurrence_id')->nullable()->index();
            $table->timestamps();
            $table->index(['desk_id', 'date', 'status']);
            $table->index(['user_id', 'date', 'status']);
        });

        Schema::create('booking_holds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('desk_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedTinyInteger('start_hour');
            $table->unsignedTinyInteger('end_hour');
            $table->char('token', 40)->unique();
            $table->timestamp('expires_at')->index();
            $table->timestamps();
            $table->index(['desk_id', 'date']);
        });

        // Puestos fijos liberados a reserva general para un día concreto.
        Schema::create('desk_releases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('desk_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();
            $table->unique(['desk_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('desk_releases');
        Schema::dropIfExists('booking_holds');
        Schema::dropIfExists('bookings');
    }
};
