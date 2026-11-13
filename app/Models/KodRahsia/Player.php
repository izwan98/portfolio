<?php

namespace App\Models\KodRahsia;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Someone in a room. `team` is 'r' | 'b' | null (spectator), `role` is 'spy' | 'ag' | null.
 * Players are identified by a random token kept in the browser; only its hash is stored.
 *
 * @property int $id
 * @property int $room_id
 * @property string $name
 * @property string|null $team
 * @property string|null $role
 * @property array $words
 * @property Carbon|null $last_seen_at
 */
class Player extends Model
{
    /** A player who has not polled for this long counts as away, and bots cover their seat. */
    public const ACTIVE_SECONDS = 60;

    protected $table = 'kod_rahsia_players';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'words' => 'array',
            'last_seen_at' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function isActive(): bool
    {
        return $this->last_seen_at !== null && $this->last_seen_at->gt(now()->subSeconds(self::ACTIVE_SECONDS));
    }
}
