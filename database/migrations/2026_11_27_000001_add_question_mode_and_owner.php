<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('game_rooms', function (Blueprint $table) {
            $table->string('question_mode', 10)->default('same')->after('question_time_limit');
        });

        Schema::table('game_matches', function (Blueprint $table) {
            $table->string('question_mode', 10)->default('same')->after('question_time_limit');
        });

        // owner_id: 0 = soal bersama (mode sama), selain itu = id pemain pemilik soal (mode berbeda).
        Schema::table('game_questions', function (Blueprint $table) {
            $table->unsignedBigInteger('owner_id')->default(0)->after('game_match_id');
            $table->unique(['game_match_id', 'owner_id', 'number']);
        });

        Schema::table('game_questions', function (Blueprint $table) {
            $table->dropUnique(['game_match_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::table('game_questions', function (Blueprint $table) {
            $table->unique(['game_match_id', 'number']);
        });

        Schema::table('game_questions', function (Blueprint $table) {
            $table->dropUnique(['game_match_id', 'owner_id', 'number']);
            $table->dropColumn('owner_id');
        });

        Schema::table('game_matches', function (Blueprint $table) {
            $table->dropColumn('question_mode');
        });

        Schema::table('game_rooms', function (Blueprint $table) {
            $table->dropColumn('question_mode');
        });
    }
};