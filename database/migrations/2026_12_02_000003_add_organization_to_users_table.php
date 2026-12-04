<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('user')->after('password');
            $table->foreignId('department_id')->nullable()->after('role')->constrained()->restrictOnDelete();
            $table->foreignId('profile_id')->nullable()->after('department_id')->constrained()->nullOnDelete();
            $table->boolean('active')->default(true)->after('profile_id');
            $table->boolean('must_change_password')->default(true)->after('active');
            $table->timestamp('last_login_at')->nullable()->after('must_change_password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('profile_id');
            $table->dropConstrainedForeignId('department_id');
            $table->dropColumn(['role', 'active', 'must_change_password', 'last_login_at']);
        });
    }
};
