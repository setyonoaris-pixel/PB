<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Team extends Model
{
    protected $fillable = [
        'match_id',
        'side',
        'name',
    ];

    public function badmintonMatch(): BelongsTo
    {
        return $this->belongsTo(BadmintonMatch::class, 'match_id');
    }

    public function players(): HasMany
    {
        return $this->hasMany(Player::class, 'team_id')->orderBy('position');
    }

    public function displayName(): string
    {
        if (filled($this->name)) {
            return $this->name;
        }

        $names = $this->players->pluck('name')->filter()->values();

        if ($names->isEmpty()) {
            return 'Tim '.$this->side;
        }

        return $names->implode(' / ');
    }
}
