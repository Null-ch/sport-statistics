<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TennisMatch extends Model
{
    protected $fillable = [
        'player1_id',
        'player2_id',
        'winner_id',
        'tournament_id',
        'match_date',
        'score',
    ];

    protected $casts = [
        'score' => 'array',
        'match_date' => 'date',
    ];

    public function player1(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player1_id');
    }

    public function player2(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player2_id');
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'winner_id');
    }
}
