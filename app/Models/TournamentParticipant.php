<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TournamentParticipant extends Model
{
    protected $fillable = [
        'tournament_id',
        'name',
        'player_one',
        'player_two',
        'seed',
    ];

    protected function casts(): array
    {
        return [
            'seed' => 'integer',
        ];
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class, 'tournament_id');
    }

    public function displayName(): string
    {
        if (filled($this->name)) {
            return $this->name;
        }

        if (filled($this->player_two)) {
            return $this->player_one.' / '.$this->player_two;
        }

        return $this->player_one;
    }

    /**
     * @return array<int, string>
     */
    public function playerNames(): array
    {
        $names = [$this->player_one];
        if (filled($this->player_two)) {
            $names[] = $this->player_two;
        }

        return $names;
    }
}
