<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matches', function (Blueprint $table) {
            $table->id();
            $table->enum('system', ['rally_point', 'classic']);
            $table->enum('match_type', ['single', 'double']);
            $table->enum('status', ['setup', 'ongoing', 'finished'])->default('ongoing');
            $table->unsignedTinyInteger('current_game')->default(1);
            $table->unsignedBigInteger('winner_team_id')->nullable()->index();
            $table->enum('first_server_side', ['A', 'B'])->default('A');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matches');
    }
};
