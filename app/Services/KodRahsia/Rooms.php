<?php

namespace App\Services\KodRahsia;

use App\Models\KodRahsia\Player;
use App\Models\KodRahsia\Room;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Rooms, players and the per-viewer view of a game. There is no cap on players per room:
 * one spymaster per team, any number of agents and spectators.
 */
class Rooms
{
    private const CODE_ALPHABET = 'BCDFGHJKLMNPQRSTVWXZ';

    private const CODE_LENGTH = 5;

    public const MAX_WORDS_PER_PLAYER = 30;

    public const STALE_DAYS = 3;

    /** @return array{0: Room, 1: Player, 2: string} */
    public function create(string $name): array
    {
        Room::where('updated_at', '<', now()->subDays(self::STALE_DAYS))->delete();

        $room = Room::create([
            'code' => $this->freshCode(),
            'state' => Engine::blank(),
            'settings' => ['own' => false],
        ]);
        [$player, $token] = $this->join($room, $name);
        $room->update(['host_id' => $player->id]);

        return [$room, $player, $token];
    }

    /** @return array{0: Player, 1: string} */
    public function join(Room $room, string $name): array
    {
        $token = Str::random(40);
        $player = $room->players()->create([
            'token_hash' => hash('sha256', $token),
            'name' => $this->cleanName($name),
            'team' => null,
            'role' => null,
            'words' => [],
            'last_seen_at' => now(),
        ]);
        $this->bump($room);

        return [$player, $token];
    }

    public function findRoom(string $code): ?Room
    {
        return Room::where('code', strtoupper($code))->first();
    }

    public function findPlayer(Room $room, ?string $token): ?Player
    {
        if (! $token) {
            return null;
        }

        return $room->players()->where('token_hash', hash('sha256', $token))->first();
    }

    public function cleanName(string $name): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', strip_tags($name)));
        if (mb_strlen($name) < 1 || mb_strlen($name) > 24) {
            throw new GameError('badName');
        }

        return $name;
    }

    /** Mark the player as present; writes at most every few seconds. */
    public function touch(Player $player): void
    {
        $wasAway = ! $player->isActive();
        if ($wasAway || $player->last_seen_at->lt(now()->subSeconds(5))) {
            $player->forceFill(['last_seen_at' => now()])->save();
            if ($wasAway) {
                $this->bump($player->room);
            }
        }
    }

    /**
     * Run $fn on the latest room state under a per-room lock, then save and bump the version.
     * $fn receives (Engine, Room, Collection $players) and may throw GameError.
     */
    public function mutate(Room $room, callable $fn): Room
    {
        return Cache::lock('kod-rahsia:'.$room->code, 10)->block(5, function () use ($room, $fn) {
            return DB::transaction(function () use ($room, $fn) {
                $room->refresh();
                $players = $room->players()->get();
                $engine = $this->engine($room, $players);
                $fn($engine, $room, $players);
                $engine->tick();
                $room->state = $engine->s;
                $room->version++;
                $room->save();

                return $room;
            });
        });
    }

    /** Advance bots / submitted reveals if something is due. Never waits for the lock. */
    public function tick(Room $room): void
    {
        $state = $room->state;
        if (! in_array($state['phase'] ?? '', ['clue', 'guess'], true)) {
            return;
        }

        Cache::lock('kod-rahsia:'.$room->code, 10)->get(function () use ($room) {
            DB::transaction(function () use ($room) {
                $room->refresh();
                $engine = $this->engine($room, $room->players()->get());
                if ($engine->tick()) {
                    $room->state = $engine->s;
                    $room->version++;
                    $room->save();
                }
            });
        });
        $room->refresh();
    }

    public function engine(Room $room, Collection $players): Engine
    {
        return new Engine($room->state, $this->humans($players), (int) now()->getTimestampMs());
    }

    /** Which seats a present person holds. */
    public function humans(Collection $players): array
    {
        $h = ['r' => ['spy' => false, 'ag' => false], 'b' => ['spy' => false, 'ag' => false]];
        foreach ($players as $p) {
            if ($p->team && $p->role && $p->isActive()) {
                $h[$p->team][$p->role] = true;
            }
        }

        return $h;
    }

    /** The room creator while present, else the longest-standing present player. */
    public function hostId(Room $room, Collection $players): ?int
    {
        $host = $players->firstWhere('id', $room->host_id);
        if ($host && $host->isActive()) {
            return $host->id;
        }

        return $players->first(fn ($p) => $p->isActive())?->id ?? $room->host_id;
    }

    public function takeSeat(Player $me, Collection $players, ?string $team, ?string $role): void
    {
        if ($team === null) {
            $me->fill(['team' => null, 'role' => null])->save();

            return;
        }
        if (! in_array($team, ['r', 'b'], true) || ! in_array($role, ['spy', 'ag'], true)) {
            throw new GameError('badSeat');
        }
        if ($role === 'spy') {
            foreach ($players as $p) {
                if ($p->id !== $me->id && $p->team === $team && $p->role === 'spy') {
                    if ($p->isActive()) {
                        throw new GameError('taken');
                    }
                    $p->fill(['role' => 'ag'])->save();   // away spymaster steps down
                }
            }
        }
        $me->fill(['team' => $team, 'role' => $role])->save();
    }

    public function addWord(Player $me, Collection $players, string $word): void
    {
        $word = trim(preg_replace('/\s+/u', ' ', $word));
        if (mb_strlen($word) < 2 || mb_strlen($word) > 20 || ! preg_match('/^\p{L}+(?:[ -]\p{L}+){0,2}$/u', $word)) {
            throw new GameError('ownErr');
        }
        $word = mb_strtoupper(mb_substr($word, 0, 1)).mb_substr($word, 1);
        $key = mb_strtolower($word);
        foreach ($players as $p) {
            foreach ($p->words as $w) {
                if (mb_strtolower($w) === $key) {
                    throw new GameError('ownDup');
                }
            }
        }
        if (count($me->words) >= self::MAX_WORDS_PER_PLAYER) {
            throw new GameError('ownMax');
        }
        $me->words = [...$me->words, $word];
        $me->save();
    }

    public function removeWord(Player $me, string $word): void
    {
        $me->words = array_values(array_filter($me->words, fn ($w) => $w !== $word));
        $me->save();
    }

    /** @return string[] */
    public function roomWords(Collection $players): array
    {
        return $players->flatMap(fn ($p) => $p->words)->values()->all();
    }

    /**
     * What one player may see. Tile colours go only to spymasters (and to everyone once the
     * game is over); agents and spectators get colours of opened tiles only. Nobody learns
     * who added which word.
     */
    public function view(Room $room, ?Player $me): array
    {
        $players = $room->players()->get();
        $s = $room->state;
        $engine = $this->engine($room, $players);
        $hostId = $this->hostId($room, $players);
        $over = $s['phase'] === 'over';
        $seesKey = $over || ($me && $me->role === 'spy' && $me->team);

        $game = null;
        if ($s['phase'] !== 'lobby') {
            $actorHuman = $engine->actorIsHuman();
            $game = [
                'tiles' => array_map(fn ($t) => [
                    'w' => $t['w'],
                    'rev' => $t['rev'],
                    'c' => ($t['rev'] || $seesKey) ? $t['c'] : null,
                ], $s['tiles']),
                'turn' => $s['turn'],
                'clue' => $s['clue'],
                'left' => $s['left'],
                'guessed' => $s['guessed'],
                'flags' => $s['flags'],
                'revealing' => (bool) $s['plan'] && $s['planBy'] === 'human',
                'thinking' => $s['phase'] === 'guess' && ! $actorHuman && ! $s['plan'],
                'actor' => $engine->inGame() ? ($actorHuman ? 'human' : 'bot') : null,
                'turnNo' => $s['turnNo'],
                'log' => $s['log'],
                'winner' => $s['winner'],
                'reason' => $s['reason'],
                'loser' => $s['loser'],
                'note' => $s['note'],
                'remaining' => ['r' => $engine->remaining('r'), 'b' => $engine->remaining('b')],
                'seesKey' => (bool) $seesKey,
            ];
        }

        return [
            'code' => $room->code,
            'version' => $room->version,
            'phase' => $s['phase'],
            'round' => $s['round'] ?? 0,
            'score' => $s['score'] ?? ['r' => 0, 'b' => 0],
            'settings' => $room->settings,
            'hostId' => $hostId,
            'dueIn' => $engine->dueIn(),
            'me' => $me ? [
                'id' => $me->id,
                'name' => $me->name,
                'team' => $me->team,
                'role' => $me->role,
                'host' => $me->id === $hostId,
                'words' => $me->words,
            ] : null,
            'players' => $players->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'team' => $p->team,
                'role' => $p->role,
                'active' => $p->isActive(),
            ])->values()->all(),
            'wordsTotal' => count($this->roomWords($players)),
            'game' => $game,
        ];
    }

    private function bump(Room $room): void
    {
        $room->increment('version');
    }

    private function freshCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < self::CODE_LENGTH; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
        } while (Room::where('code', $code)->exists());

        return $code;
    }
}
