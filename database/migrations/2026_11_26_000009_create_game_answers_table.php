<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_question_id')->constrained('game_questions')->cascadeOnDelete();
            $table->foreignId('game_match_id')->constrained('game_matches')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            $table->bigInteger('answer');
            $table->boolean('is_correct');
            $table->unsignedInteger('response_time_ms');
            $table->smallInteger('pull_amount')->default(0);
            $table->timestamp('submitted_at', 3);
            $table->timestamps();

            // Mencegah jawaban ganda pada soal yang sama
            $table->unique(['game_question_id', 'user_id']);
            $table->index(['game_match_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_answers');
    }
};