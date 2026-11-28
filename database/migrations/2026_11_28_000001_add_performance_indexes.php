<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->index('created_at');
        });

        Schema::table('game_matches', function (Blueprint $table) {
            $table->index(['status', 'finished_at']);
            $table->index(['winner_id', 'finished_at']);
        });
    }

    public function down(): void
    {
        Schema::table('game_matches', function (Blueprint $table) {
            $table->dropIndex(['winner_id', 'finished_at']);
            $table->dropIndex(['status', 'finished_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
        });
    }
};