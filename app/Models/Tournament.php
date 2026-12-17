<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tournament extends Model
{
    protected $fillable = [
        'name',
        'format',
        'scoring_system',
        'match_type',
        'status',
        'winner_participant_id',
    ];

    public function participants(): HasMany
    {
        return $this->hasMany(TournamentParticipant::class, 'tournament_id')->orderBy('seed');
    }

    public function fixtures(): HasMany
    {
        return $this->hasMany(TournamentFixture::class, 'tournament_id')
            ->orderBy('round')
            ->orderBy('match_order');
    }

    public function winnerParticipant(): BelongsTo
    {
        return $this->belongsTo(TournamentParticipant::class, 'winner_participant_id');
    }

    public function isCompetition(): bool
    {
        return $this->format === 'competition';
    }

    public function isKnockout(): bool
    {
        return $this->format === 'knockout';
    }
}
