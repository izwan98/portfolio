<?php

namespace App\Services\KodRahsia;

/**
 * Kod Rahsia rules and bots, ported from the single-file prototype.
 *
 * Works on a plain state array so it can be stored as JSON on the room. Time-based
 * steps (bot clues, bot guesses, opening submitted tiles one by one) are not run by a
 * worker: each poll calls tick(), which performs whatever is due.
 *
 * $humans says which seats a present person holds right now:
 * ['r' => ['spy' => bool, 'ag' => bool], 'b' => [...]]. Any seat without one is a bot.
 */
class Engine
{
    public const CLUE_DELAY = 1500;   // bot spymaster thinking time

    public const GUESS_DELAY = 900;   // bot agents before planning

    public const PLAN_DELAY = 500;    // plan made, first bot guess

    public const BOT_STEP = 1200;     // between bot guesses

    public const REVEAL_STEP = 850;   // between submitted human flags

    public const BOT_MISTAKE = 0.06;

    public function __construct(public array $s, private array $humans, private int $now) {}

    public static function blank(): array
    {
        return ['phase' => 'lobby', 'round' => 0, 'score' => ['r' => 0, 'b' => 0]];
    }

    public static function other(string $c): string
    {
        return $c === 'r' ? 'b' : 'r';
    }

    /** @param  array<int, array{w: string, tags: string[]}>  $words */
    public function deal(array $words): void
    {
        $first = random_int(0, 1) ? 'r' : 'b';
        $cols = array_merge(array_fill(0, 9, $first), array_fill(0, 8, self::other($first)), array_fill(0, 7, 'n'), ['x']);
        shuffle($cols);

        $this->s = [
            'phase' => 'clue',
            'round' => ($this->s['round'] ?? 0) + 1,
            'score' => $this->s['score'] ?? ['r' => 0, 'b' => 0],
            'tiles' => array_map(fn ($x, $c) => ['w' => $x['w'], 'tags' => array_values($x['tags']), 'c' => $c, 'rev' => false], $words, $cols),
            'turn' => $first,
            'clue' => null,
            'left' => 0,
            'guessed' => 0,
            'flags' => [],
            'plan' => [],
            'planBy' => null,
            'nextAt' => null,
            'turnNo' => 0,
            'log' => [],
            'used' => [],
            'winner' => null,
            'reason' => null,
            'loser' => null,
            'note' => null,
        ];
    }

    public function backToLobby(): void
    {
        $this->s = ['phase' => 'lobby', 'round' => $this->s['round'] ?? 0, 'score' => $this->s['score'] ?? ['r' => 0, 'b' => 0]];
    }

    public function inGame(): bool
    {
        return in_array($this->s['phase'], ['clue', 'guess'], true);
    }

    public function actorIsHuman(): bool
    {
        if (! $this->inGame()) {
            return false;
        }

        return (bool) ($this->humans[$this->s['turn']][$this->s['phase'] === 'clue' ? 'spy' : 'ag'] ?? false);
    }

    public function remaining(string $c): int
    {
        return count(array_filter($this->s['tiles'] ?? [], fn ($t) => $t['c'] === $c && ! $t['rev']));
    }

    /** @return int[] */
    private function openIdx(): array
    {
        $o = [];
        foreach ($this->s['tiles'] as $i => $t) {
            if (! $t['rev']) {
                $o[] = $i;
            }
        }

        return $o;
    }

    /** Every board word, and every single word inside a multi-word entry, lowercased. */
    public function boardTokens(): array
    {
        $set = [];
        foreach ($this->s['tiles'] as $t) {
            $lw = mb_strtolower($t['w']);
            $set[$lw] = true;
            foreach (preg_split('/[\s-]+/u', $lw) as $p) {
                $set[$p] = true;
            }
        }

        return $set;
    }

    /* ---------------- human actions ---------------- */

    public function giveClue(string $word, int $n): void
    {
        if ($this->s['phase'] !== 'clue' || ! $this->actorIsHuman()) {
            throw new GameError('notYourTurn');
        }
        $word = trim($word);
        if (! preg_match('/^\p{L}{2,20}$/u', $word)) {
            throw new GameError('eOne');
        }
        if (isset($this->boardTokens()[mb_strtolower($word)])) {
            throw new GameError('eBoard');
        }
        if ($n < 1 || $n > 6) {
            throw new GameError('eNum');
        }
        $this->setClue($word, $n, 'human');
    }

    public function toggleFlag(int $i): void
    {
        $this->assertHumanGuessing();
        $t = $this->s['tiles'][$i] ?? null;
        if ($t === null || $t['rev']) {
            throw new GameError('badTile');
        }
        $at = array_search($i, $this->s['flags'], true);
        if ($at !== false) {
            array_splice($this->s['flags'], $at, 1);
        } elseif (count($this->s['flags']) < $this->s['left']) {
            $this->s['flags'][] = $i;
        }
    }

    public function submitFlags(): void
    {
        $this->assertHumanGuessing();
        if (! $this->s['flags']) {
            throw new GameError('noFlags');
        }
        $this->s['plan'] = $this->s['flags'];
        $this->s['planBy'] = 'human';
        $this->s['flags'] = [];
        $this->s['nextAt'] = $this->now;
        $this->tick();
    }

    public function humanEndTurn(): void
    {
        $this->assertHumanGuessing();
        if ($this->s['guessed'] < 1) {
            throw new GameError('needGuess');
        }
        $this->endTurn();
    }

    private function assertHumanGuessing(): void
    {
        if ($this->s['phase'] !== 'guess' || ! $this->actorIsHuman()) {
            throw new GameError('notYourTurn');
        }
        if ($this->s['plan']) {
            throw new GameError('busy');
        }
    }

    /* ---------------- core rules ---------------- */

    private function setClue(string $word, int $n, string $by): void
    {
        $this->s['clue'] = ['word' => $word, 'n' => $n, 'by' => $by];
        $this->s['used'][] = mb_strtolower($word);
        $this->s['phase'] = 'guess';
        $this->s['left'] = $n + 1;
        $this->s['guessed'] = 0;
        $this->s['flags'] = [];
        $this->s['plan'] = [];
        $this->s['planBy'] = null;
        $this->s['nextAt'] = null;
        $this->s['note'] = null;
        $this->s['log'][] = ['team' => $this->s['turn'], 'word' => $word, 'n' => $n, 'guesses' => []];
    }

    private function endTurn(): void
    {
        $this->s['turn'] = self::other($this->s['turn']);
        $this->s['phase'] = 'clue';
        $this->s['clue'] = null;
        $this->s['flags'] = [];
        $this->s['plan'] = [];
        $this->s['planBy'] = null;
        $this->s['nextAt'] = null;
        $this->s['turnNo']++;
    }

    private function finish(string $winner, string $reason, ?string $loser = null): void
    {
        $this->s['phase'] = 'over';
        $this->s['winner'] = $winner;
        $this->s['reason'] = $reason;
        $this->s['loser'] = $loser;
        $this->s['plan'] = [];
        $this->s['flags'] = [];
        $this->s['nextAt'] = null;
        $this->s['score'][$winner] = ($this->s['score'][$winner] ?? 0) + 1;
    }

    private function reveal(int $i): void
    {
        $t = &$this->s['tiles'][$i];
        if ($t['rev'] || $this->s['phase'] !== 'guess') {
            return;
        }
        $t['rev'] = true;
        $c = $t['c'];
        $w = $t['w'];
        unset($t);

        $this->s['guessed']++;
        $me = $this->s['turn'];
        $en = self::other($me);
        $this->s['log'][count($this->s['log']) - 1]['guesses'][] = ['w' => $w, 'c' => $c];

        if ($c === 'x') {
            $this->finish($en, 'kantoi', $me);
        } elseif ($c === $me) {
            if ($this->remaining($me) === 0) {
                $this->finish($me, 'all');
            } elseif (--$this->s['left'] <= 0) {
                $this->endTurn();
            }
        } elseif ($c === $en) {
            $this->remaining($en) === 0 ? $this->finish($en, 'all') : $this->endTurn();
        } else {
            $this->endTurn();
        }
    }

    /**
     * Run whatever is due: the next tile of a submitted or bot plan, or a bot's clue / guess plan.
     * Returns true when the state changed.
     */
    public function tick(): bool
    {
        $changed = false;

        for ($guard = 0; $guard < 6 && $this->inGame(); $guard++) {
            if ($this->s['plan']) {
                $this->s['nextAt'] ??= $this->now;
                if ($this->now < $this->s['nextAt']) {
                    break;
                }
                $turnNo = $this->s['turnNo'];
                $by = $this->s['planBy'];
                $this->reveal(array_shift($this->s['plan']));
                $changed = true;

                $sameTurn = $this->s['phase'] === 'guess' && $this->s['turnNo'] === $turnNo;
                if ($sameTurn && $this->s['plan']) {
                    $this->s['nextAt'] = $this->now + ($by === 'bot' ? self::BOT_STEP : self::REVEAL_STEP);
                } elseif ($sameTurn && $by === 'bot') {
                    $this->endTurn();   // bots never use the extra guess
                } elseif ($sameTurn) {
                    $this->s['planBy'] = null;
                    $this->s['nextAt'] = null;
                }

                continue;
            }

            if ($this->actorIsHuman()) {
                if ($this->s['nextAt'] !== null) {
                    $this->s['nextAt'] = null;
                    $changed = true;
                }
                break;
            }

            if ($this->s['nextAt'] === null) {
                $this->s['nextAt'] = $this->now + ($this->s['phase'] === 'clue' ? self::CLUE_DELAY : self::GUESS_DELAY);
                $changed = true;
                break;
            }
            if ($this->now < $this->s['nextAt']) {
                break;
            }

            if ($this->s['phase'] === 'clue') {
                $this->botClue();
            } else {
                $this->s['flags'] = [];
                $this->s['plan'] = $this->botPlan();
                $this->s['planBy'] = 'bot';
                $this->s['nextAt'] = $this->now + self::PLAN_DELAY;
            }
            $changed = true;
        }

        return $changed;
    }

    /** Milliseconds until tick() has something to do, or null. */
    public function dueIn(): ?int
    {
        if (! $this->inGame() || $this->s['nextAt'] === null) {
            return null;
        }

        return max(0, $this->s['nextAt'] - $this->now);
    }

    /* ---------------- bots ---------------- */

    private function botClue(): void
    {
        $me = $this->s['turn'];
        $en = self::other($me);
        $banned = $this->boardTokens();
        $stats = [];

        foreach ($this->s['tiles'] as $t) {
            if ($t['rev']) {
                continue;
            }
            foreach ($t['tags'] as $tag) {
                $stats[$tag] ??= ['own' => 0, 'en' => 0, 'n' => 0, 'x' => 0];
                $key = $t['c'] === $me ? 'own' : ($t['c'] === $en ? 'en' : $t['c']);
                $stats[$tag][$key]++;
            }
        }

        $opts = array_values(array_filter(array_keys($stats), fn ($g) => $stats[$g]['own'] > 0 && ! isset($banned[$g]) && ! in_array($g, $this->s['used'], true)));
        $safe = array_values(array_filter($opts, fn ($g) => $stats[$g]['en'] === 0 && $stats[$g]['x'] === 0));
        if (! $safe) {
            $safe = array_values(array_filter($opts, fn ($g) => $stats[$g]['x'] === 0));
        }
        if (! $safe) {
            $safe = $opts;
        }

        if (! $safe) {
            // Nothing usable (e.g. a player word with no tags): give its first letter.
            foreach ($this->s['tiles'] as $t) {
                if (! $t['rev'] && $t['c'] === $me) {
                    $this->setClue(mb_strtoupper(mb_substr($t['w'], 0, 1)).'…', 1, 'bot');

                    return;
                }
            }
        }

        $score = fn ($g) => min($stats[$g]['own'], 4) * 10 - $stats[$g]['n'] * 5 - $stats[$g]['en'] * 12;
        $best = max(array_map($score, $safe));
        $top = array_values(array_filter($safe, fn ($g) => $score($g) === $best));
        $word = $top[array_rand($top)];
        $this->setClue($word, min($stats[$word]['own'], 4), 'bot');
    }

    /** @return int[] tile indexes the bot agents will open, in order */
    private function botPlan(): array
    {
        $clue = $this->s['clue'];
        $word = $clue['word'];
        $n = $clue['n'];
        $tag = mb_strtolower($word);
        $open = $this->openIdx();

        if ($clue['by'] === 'bot' && str_ends_with($word, '…')) {
            $letter = mb_strtolower(mb_substr($word, 0, 1));
            $same = array_values(array_filter($open, fn ($i) => mb_strtolower(mb_substr($this->s['tiles'][$i]['w'], 0, 1)) === $letter));

            return [$this->pick($same ?: $open)];
        }

        if ($clue['by'] === 'bot') {
            return $this->tagPlan($tag, $n, self::BOT_MISTAKE) ?: [$this->pick($open)];
        }

        // A person's clue: known tag first, then a loose match, else one random guess.
        if (WordBank::isTag($tag) || $this->anyTileHasTag($tag)) {
            $p = $this->tagPlan($tag, $n, 0);
            if ($p) {
                return $p;
            }
        }

        $prefix = mb_strlen($tag) >= 4 ? mb_substr($tag, 0, 4) : null;
        $loose = array_values(array_filter($open, function ($i) use ($tag, $prefix) {
            $t = $this->s['tiles'][$i];
            if (str_contains(mb_strtolower($t['w']), $tag)) {
                return true;
            }
            foreach ($t['tags'] as $x) {
                if (($prefix !== null && str_starts_with($x, $prefix)) || (mb_strlen($x) >= 4 && str_contains($tag, $x))) {
                    return true;
                }
            }

            return false;
        }));
        if ($loose) {
            shuffle($loose);

            return array_slice($loose, 0, $n);
        }

        $this->s['note'] = 'unsure';

        return [$this->pick($open)];
    }

    private function anyTileHasTag(string $tag): bool
    {
        foreach ($this->s['tiles'] as $t) {
            if (in_array($tag, $t['tags'], true)) {
                return true;
            }
        }

        return false;
    }

    /** @return int[] */
    private function tagPlan(string $tag, int $n, float $mistake): array
    {
        $open = $this->openIdx();
        $cand = array_values(array_filter($open, fn ($i) => in_array($tag, $this->s['tiles'][$i]['tags'], true)));
        shuffle($cand);
        $cand = array_slice($cand, 0, $n);

        $plan = [];
        foreach ($cand as $c) {
            if ($mistake > 0 && mt_rand() / mt_getrandmax() < $mistake) {
                $pool = array_values(array_filter($open, fn ($i) => ! in_array($i, $plan, true) && ! in_array($i, $cand, true)));
                if ($pool) {
                    $plan[] = $this->pick($pool);

                    continue;
                }
            }
            $plan[] = $c;
        }

        return $plan;
    }

    private function pick(array $a): int
    {
        return $a[array_rand($a)];
    }
}
