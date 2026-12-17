<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tournament_fixtures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained('tournaments')->cascadeOnDelete();
            $table->unsignedInteger('round');
            $table->unsignedInteger('match_order');
            $table->unsignedBigInteger('participant_a_id')->nullable()->index();
            $table->unsignedBigInteger('participant_b_id')->nullable()->index();
            $table->unsignedBigInteger('winner_participant_id')->nullable()->index();
            $table->unsignedBigInteger('badminton_match_id')->nullable()->index();
            $table->boolean('is_bye')->default(false);
            $table->unsignedBigInteger('next_fixture_id')->nullable()->index();
            $table->enum('next_fixture_slot', ['A', 'B'])->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tournament_fixtures');
    }
};
