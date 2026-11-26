<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_match_id')->constrained('game_matches')->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->string('operation', 20);
            $table->unsignedInteger('operand_a');
            $table->unsignedInteger('operand_b');
            $table->bigInteger('correct_answer');

            $table->timestamp('issued_at', 3);
            $table->timestamp('expires_at', 3)->nullable();
            $table->timestamp('closed_at', 3)->nullable();
            $table->foreignId('answered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['game_match_id', 'number']);
            $table->index(['game_match_id', 'closed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_questions');
    }
};