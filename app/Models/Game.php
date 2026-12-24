<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Game extends Model
{
    protected $fillable = [
        'match_id',
        'game_number',
        'score_a',
        'score_b',
        'winner_team_id',
        'is_finished',
        'current_server_player_id',
        'team_a_right_player_id',
        'team_a_left_player_id',
        'team_b_right_player_id',
        'team_b_left_player_id',
        'team_a_last_server_player_id',
        'team_b_last_server_player_id',
        'sides_swapped_at_interval',
        'service_chances_remaining',
        'setting_target',
        'setting_pending_at',
        'setting_pending_side',
        'setting_decided_13',
        'setting_decided_14',
    ];

    protected function casts(): array
    {
        return [
            'game_number' => 'integer',
            'score_a' => 'integer',
            'score_b' => 'integer',
            'is_finished' => 'boolean',
            'sides_swapped_at_interval' => 'boolean',
            'service_chances_remaining' => 'integer',
            'setting_target' => 'integer',
            'setting_pending_at' => 'integer',
            'setting_decided_13' => 'boolean',
            'setting_decided_14' => 'boolean',
        ];
    }

    public function badmintonMatch(): BelongsTo
    {
        return $this->belongsTo(BadmintonMatch::class, 'match_id');
    }

    public function rallies(): HasMany
    {
        return $this->hasMany(Rally::class, 'game_id')->orderBy('rally_number');
    }

    public function winnerTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'winner_team_id');
    }

    public function currentServer(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'current_server_player_id');
    }

    public function scoreForSide(string $side): int
    {
        return $side === 'A' ? $this->score_a : $this->score_b;
    }
}
