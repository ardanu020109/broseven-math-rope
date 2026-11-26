<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable()->unique()->after('name');
            $table->string('role', 20)->default('user')->index()->after('password');
            $table->boolean('is_active')->default(true)->index()->after('role');
            $table->string('avatar_path')->nullable()->after('is_active');
            $table->timestamp('last_login_at')->nullable()->after('avatar_path');
            $table->timestamp('deactivated_at')->nullable()->after('last_login_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropIndex(['role']);
            $table->dropIndex(['is_active']);
            $table->dropColumn([
                'username',
                'role',
                'is_active',
                'avatar_path',
                'last_login_at',
                'deactivated_at',
            ]);
        });
    }
};