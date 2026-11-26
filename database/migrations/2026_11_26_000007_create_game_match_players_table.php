<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_match_players', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_match_id')->constrained('game_matches')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('side', 10);

            $table->unsignedInteger('score')->default(0);
            $table->unsignedInteger('correct_answers')->default(0);
            $table->unsignedInteger('wrong_answers')->default(0);
            $table->unsignedInteger('total_response_ms')->default(0);
            $table->boolean('is_winner')->default(false);
            $table->boolean('left_early')->default(false);
            $table->timestamps();

            $table->unique(['game_match_id', 'user_id']);
            $table->unique(['game_match_id', 'side']);
            $table->index(['user_id', 'is_winner']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_match_players');
    }
};