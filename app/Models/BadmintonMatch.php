<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BadmintonMatch extends Model
{
    protected $table = 'matches';

    protected $fillable = [
        'system',
        'match_type',
        'status',
        'current_game',
        'winner_team_id',
        'first_server_side',
        'tournament_fixture_id',
    ];

    protected function casts(): array
    {
        return [
            'current_game' => 'integer',
        ];
    }

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class, 'match_id');
    }

    public function games(): HasMany
    {
        return $this->hasMany(Game::class, 'match_id')->orderBy('game_number');
    }

    public function winnerTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'winner_team_id');
    }

    public function tournamentFixture(): BelongsTo
    {
        return $this->belongsTo(TournamentFixture::class, 'tournament_fixture_id');
    }

    public function teamA(): ?Team
    {
        return $this->teams->firstWhere('side', 'A');
    }

    public function teamB(): ?Team
    {
        return $this->teams->firstWhere('side', 'B');
    }

    public function activeGame(): ?Game
    {
        return $this->games->firstWhere('game_number', $this->current_game);
    }

    public function isDouble(): bool
    {
        return $this->match_type === 'double';
    }

    public function isClassic(): bool
    {
        return $this->system === 'classic';
    }
}
