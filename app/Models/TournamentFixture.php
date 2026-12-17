<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TournamentFixture extends Model
{
    protected $fillable = [
        'tournament_id',
        'round',
        'match_order',
        'participant_a_id',
        'participant_b_id',
        'winner_participant_id',
        'badminton_match_id',
        'is_bye',
        'next_fixture_id',
        'next_fixture_slot',
    ];

    protected function casts(): array
    {
        return [
            'round' => 'integer',
            'match_order' => 'integer',
            'is_bye' => 'boolean',
        ];
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class, 'tournament_id');
    }

    public function participantA(): BelongsTo
    {
        return $this->belongsTo(TournamentParticipant::class, 'participant_a_id');
    }

    public function participantB(): BelongsTo
    {
        return $this->belongsTo(TournamentParticipant::class, 'participant_b_id');
    }

    public function winnerParticipant(): BelongsTo
    {
        return $this->belongsTo(TournamentParticipant::class, 'winner_participant_id');
    }

    public function badmintonMatch(): BelongsTo
    {
        return $this->belongsTo(BadmintonMatch::class, 'badminton_match_id');
    }

    public function nextFixture(): BelongsTo
    {
        return $this->belongsTo(self::class, 'next_fixture_id');
    }

    public function isReadyToPlay(): bool
    {
        return ! $this->is_bye
            && $this->participant_a_id !== null
            && $this->participant_b_id !== null
            && $this->winner_participant_id === null;
    }
}
