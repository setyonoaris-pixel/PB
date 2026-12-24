<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Rally extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'game_id',
        'rally_number',
        'winner_team_id',
        'server_player_id',
        'receiver_player_id',
        'server_side',
        'point_awarded',
        'score_a_before',
        'score_b_before',
        'score_a_after',
        'score_b_after',
        'prev_server_player_id',
        'prev_team_a_right_player_id',
        'prev_team_a_left_player_id',
        'prev_team_b_right_player_id',
        'prev_team_b_left_player_id',
        'prev_team_a_last_server_player_id',
        'prev_team_b_last_server_player_id',
        'prev_service_chances_remaining',
        'prev_setting_target',
        'prev_setting_pending_at',
        'prev_setting_pending_side',
        'prev_setting_decided_13',
        'prev_setting_decided_14',
    ];

    protected function casts(): array
    {
        return [
            'rally_number' => 'integer',
            'point_awarded' => 'boolean',
            'score_a_before' => 'integer',
            'score_b_before' => 'integer',
            'score_a_after' => 'integer',
            'score_b_after' => 'integer',
            'prev_service_chances_remaining' => 'integer',
            'prev_setting_target' => 'integer',
            'prev_setting_pending_at' => 'integer',
            'prev_setting_decided_13' => 'boolean',
            'prev_setting_decided_14' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class, 'game_id');
    }

    public function winnerTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'winner_team_id');
    }

    public function serverPlayer(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'server_player_id');
    }

    public function receiverPlayer(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'receiver_player_id');
    }
}
