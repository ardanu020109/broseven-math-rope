<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_room_id')->constrained('game_rooms')->cascadeOnDelete();
            $table->string('status', 20)->default('countdown');

            // Snapshot pengaturan saat pertandingan dimulai
            $table->unsignedSmallInteger('level');
            $table->json('operations');
            $table->unsignedTinyInteger('win_position')->default(10);
            $table->unsignedSmallInteger('question_time_limit')->default(15);
            $table->boolean('wrong_answer_penalty')->default(false);

            // Posisi tali: kiri negatif, kanan positif, mulai dari 0
            $table->smallInteger('rope_position')->default(0);
            $table->unsignedInteger('question_count')->default(0);

            $table->foreignId('winner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('winner_side', 10)->nullable();

            $table->timestamp('countdown_ends_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index(['game_room_id', 'status']);
            $table->index('finished_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_matches');
    }
};