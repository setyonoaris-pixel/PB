<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('games', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->cascadeOnDelete();
            $table->unsignedTinyInteger('game_number');
            $table->unsignedInteger('score_a')->default(0);
            $table->unsignedInteger('score_b')->default(0);
            $table->unsignedBigInteger('winner_team_id')->nullable()->index();
            $table->boolean('is_finished')->default(false);
            $table->unsignedBigInteger('current_server_player_id')->nullable()->index();
            $table->unsignedBigInteger('team_a_right_player_id')->nullable();
            $table->unsignedBigInteger('team_a_left_player_id')->nullable();
            $table->unsignedBigInteger('team_b_right_player_id')->nullable();
            $table->unsignedBigInteger('team_b_left_player_id')->nullable();
            $table->boolean('sides_swapped_at_interval')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('games');
    }
};
