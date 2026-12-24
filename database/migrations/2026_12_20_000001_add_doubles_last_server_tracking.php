<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->unsignedBigInteger('team_a_last_server_player_id')->nullable()->after('team_a_left_player_id');
            $table->unsignedBigInteger('team_b_last_server_player_id')->nullable()->after('team_b_left_player_id');
        });

        Schema::table('rallies', function (Blueprint $table) {
            $table->unsignedBigInteger('prev_team_a_last_server_player_id')->nullable()->after('prev_team_a_left_player_id');
            $table->unsignedBigInteger('prev_team_b_last_server_player_id')->nullable()->after('prev_team_b_left_player_id');
        });
    }

    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->dropColumn(['team_a_last_server_player_id', 'team_b_last_server_player_id']);
        });

        Schema::table('rallies', function (Blueprint $table) {
            $table->dropColumn(['prev_team_a_last_server_player_id', 'prev_team_b_last_server_player_id']);
        });
    }
};
