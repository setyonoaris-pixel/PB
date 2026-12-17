<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rallies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained('games')->cascadeOnDelete();
            $table->unsignedInteger('rally_number');
            $table->foreignId('winner_team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('server_player_id')->constrained('players')->cascadeOnDelete();
            $table->unsignedBigInteger('receiver_player_id')->nullable();
            $table->enum('server_side', ['left', 'right']);
            $table->boolean('point_awarded')->default(true);
            $table->unsignedInteger('score_a_before');
            $table->unsignedInteger('score_b_before');
            $table->unsignedInteger('score_a_after');
            $table->unsignedInteger('score_b_after');
            $table->unsignedBigInteger('prev_server_player_id')->nullable();
            $table->unsignedBigInteger('prev_team_a_right_player_id')->nullable();
            $table->unsignedBigInteger('prev_team_a_left_player_id')->nullable();
            $table->unsignedBigInteger('prev_team_b_right_player_id')->nullable();
            $table->unsignedBigInteger('prev_team_b_left_player_id')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rallies');
    }
};
