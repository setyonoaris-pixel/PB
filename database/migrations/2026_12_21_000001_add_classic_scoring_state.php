<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->unsignedTinyInteger('service_chances_remaining')->default(0)->after('sides_swapped_at_interval');
            $table->unsignedSmallInteger('setting_target')->nullable()->after('service_chances_remaining');
            $table->unsignedTinyInteger('setting_pending_at')->nullable()->after('setting_target');
            $table->char('setting_pending_side', 1)->nullable()->after('setting_pending_at');
            $table->boolean('setting_decided_13')->default(false)->after('setting_pending_side');
            $table->boolean('setting_decided_14')->default(false)->after('setting_decided_13');
        });

        Schema::table('rallies', function (Blueprint $table) {
            $table->unsignedTinyInteger('prev_service_chances_remaining')->nullable()->after('prev_team_b_last_server_player_id');
            $table->unsignedSmallInteger('prev_setting_target')->nullable()->after('prev_service_chances_remaining');
            $table->unsignedTinyInteger('prev_setting_pending_at')->nullable()->after('prev_setting_target');
            $table->char('prev_setting_pending_side', 1)->nullable()->after('prev_setting_pending_at');
            $table->boolean('prev_setting_decided_13')->nullable()->after('prev_setting_pending_side');
            $table->boolean('prev_setting_decided_14')->nullable()->after('prev_setting_decided_13');
        });
    }

    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->dropColumn([
                'service_chances_remaining',
                'setting_target',
                'setting_pending_at',
                'setting_pending_side',
                'setting_decided_13',
                'setting_decided_14',
            ]);
        });

        Schema::table('rallies', function (Blueprint $table) {
            $table->dropColumn([
                'prev_service_chances_remaining',
                'prev_setting_target',
                'prev_setting_pending_at',
                'prev_setting_pending_side',
                'prev_setting_decided_13',
                'prev_setting_decided_14',
            ]);
        });
    }
};
