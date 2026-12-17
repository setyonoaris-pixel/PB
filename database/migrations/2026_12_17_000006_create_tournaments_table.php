<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tournaments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('format', ['competition', 'knockout']);
            $table->enum('scoring_system', ['rally_point', 'classic'])->default('rally_point');
            $table->enum('match_type', ['single', 'double'])->default('single');
            $table->enum('status', ['ongoing', 'finished'])->default('ongoing');
            $table->unsignedBigInteger('winner_participant_id')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tournaments');
    }
};
