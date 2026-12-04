<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** El correo pasa a ser opcional: sin correo, el usuario no recibe avisos (sigue siendo único si se indica). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->string('email')->nullable()->change());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->string('email')->nullable(false)->change());
    }
};
