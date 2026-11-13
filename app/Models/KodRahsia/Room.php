<?php

namespace App\Models\KodRahsia;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A Kod Rahsia room. `state` is the authoritative game record (see Engine);
 * it never leaves the server unfiltered.
 *
 * @property int $id
 * @property string $code
 * @property int|null $host_id
 * @property array $state
 * @property array $settings
 * @property int $version
 */
class Room extends Model
{
    protected $table = 'kod_rahsia_rooms';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'state' => 'array',
            'settings' => 'array',
            'version' => 'integer',
        ];
    }

    public function players(): HasMany
    {
        return $this->hasMany(Player::class)->orderBy('id');
    }
}
