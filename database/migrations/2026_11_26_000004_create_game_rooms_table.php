<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_rooms', function (Blueprint $table) {
            $table->id();
            $table->string('code', 8)->unique();
            $table->foreignId('host_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('waiting');

            // Pengaturan game yang disepakati kedua pemain
            $table->unsignedSmallInteger('level')->default(10);
            $table->json('operations');
            $table->unsignedTinyInteger('win_position')->default(10);
            $table->unsignedSmallInteger('question_time_limit')->default(15);
            $table->boolean('wrong_answer_penalty')->default(false);

            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index(['host_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_rooms');
    }
};