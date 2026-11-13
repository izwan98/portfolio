<?php

namespace Tests\Feature;

use App\Models\KodRahsia\Room;
use App\Services\KodRahsia\Engine;
use App\Services\KodRahsia\WordBank;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class KodRahsiaTest extends TestCase
{
    use RefreshDatabase;

    private function create(string $name = 'Izwan'): array
    {
        $r = $this->flushHeaders()->postJson('/kod-rahsia/api/rooms', ['name' => $name])->assertCreated()->json();

        return [$r['state']['code'], $r['token']];
    }

    private function join(string $code, string $name): string
    {
        return $this->flushHeaders()->postJson("/kod-rahsia/api/rooms/$code/join", ['name' => $name])->assertCreated()->json('token');
    }

    private function act(string $code, string $token, array $body)
    {
        return $this->flushHeaders()->withHeader('X-KR-Token', $token)->postJson("/kod-rahsia/api/rooms/$code/action", $body);
    }

    private function poll(string $code, ?string $token = null): array
    {
        $req = $token ? $this->flushHeaders()->withHeader('X-KR-Token', $token) : $this->flushHeaders();

        return $req->getJson("/kod-rahsia/api/rooms/$code")->assertOk()->json('state');
    }

    public function test_pages_load(): void
    {
        $this->get('/kod-rahsia')->assertOk()->assertSee('data-base', false);
        $this->get('/kod-rahsia/ABCDE')->assertOk()->assertSee('data-code="ABCDE"', false);
    }

    public function test_room_has_no_player_limit(): void
    {
        [$code, $host] = $this->create();
        for ($i = 1; $i <= 30; $i++) {
            $tok = $this->join($code, "Kawan $i");
            $this->act($code, $tok, ['type' => 'seat', 'team' => $i % 2 ? 'r' : 'b', 'role' => 'ag'])->assertOk();
        }

        $state = $this->poll($code, $host);
        $this->assertCount(31, $state['players']);
        $this->assertTrue($state['me']['host']);
        $this->assertSame(30, collect($state['players'])->where('role', 'ag')->count());
    }

    public function test_unknown_room_is_404(): void
    {
        $this->getJson('/kod-rahsia/api/rooms/ZZZZZ')->assertNotFound();
    }

    public function test_only_one_present_spymaster_per_team(): void
    {
        [$code, $host] = $this->create();
        $b = $this->join($code, 'Aina');
        $this->act($code, $host, ['type' => 'seat', 'team' => 'r', 'role' => 'spy'])->assertOk();
        $this->act($code, $b, ['type' => 'seat', 'team' => 'r', 'role' => 'spy'])->assertStatus(422)->assertJson(['error' => 'taken']);
    }

    public function test_only_host_can_start(): void
    {
        [$code, $host] = $this->create();
        $b = $this->join($code, 'Aina');
        $this->act($code, $b, ['type' => 'start'])->assertStatus(422)->assertJson(['error' => 'notHost']);
        $this->act($code, $host, ['type' => 'start'])->assertOk()->assertJsonPath('state.phase', 'clue');
    }

    public function test_agents_never_see_unopened_colours_but_spymasters_do(): void
    {
        [$code, $host] = $this->create();
        $spy = $this->join($code, 'Spy');
        $this->act($code, $host, ['type' => 'seat', 'team' => 'r', 'role' => 'ag']);
        $this->act($code, $spy, ['type' => 'seat', 'team' => 'r', 'role' => 'spy']);
        $this->act($code, $host, ['type' => 'start'])->assertOk();

        $agentView = $this->poll($code, $host)['game']['tiles'];
        $this->assertTrue(collect($agentView)->every(fn ($t) => $t['rev'] || $t['c'] === null));
        $this->assertArrayNotHasKey('tags', $agentView[0]);

        $spyView = $this->poll($code, $spy)['game']['tiles'];
        $this->assertTrue(collect($spyView)->every(fn ($t) => $t['c'] !== null));

        $anon = $this->poll($code)['game']['tiles'];
        $this->assertTrue(collect($anon)->every(fn ($t) => $t['rev'] || $t['c'] === null));
    }

    public function test_human_clue_flag_and_submit(): void
    {
        [$code, $host] = $this->create();
        $spy = $this->join($code, 'Spy');
        $this->act($code, $host, ['type' => 'seat', 'team' => 'r', 'role' => 'ag']);
        $this->act($code, $spy, ['type' => 'seat', 'team' => 'r', 'role' => 'spy']);
        $other = $this->join($code, 'Biru');
        $this->act($code, $other, ['type' => 'seat', 'team' => 'b', 'role' => 'spy']);
        $agB = $this->join($code, 'Biru ejen');
        $this->act($code, $agB, ['type' => 'seat', 'team' => 'b', 'role' => 'ag']);

        // Force red to start so the humans act first.
        $this->act($code, $host, ['type' => 'start'])->assertOk();
        $room = Room::first();
        $state = $room->state;
        $state['turn'] = 'r';
        $room->update(['state' => $state]);

        $board = collect($this->poll($code, $spy)['game']['tiles']);
        $boardWord = $board->first()['w'];
        $this->act($code, $spy, ['type' => 'clue', 'word' => $boardWord, 'n' => 2])->assertStatus(422);
        $this->act($code, $spy, ['type' => 'clue', 'word' => 'dua kata', 'n' => 2])->assertStatus(422)->assertJson(['error' => 'eOne']);
        $this->act($code, $host, ['type' => 'clue', 'word' => 'zzqx', 'n' => 2])->assertStatus(422)->assertJson(['error' => 'notYourTurn']);
        $this->act($code, $spy, ['type' => 'clue', 'word' => 'zzqx', 'n' => 2])->assertOk()->assertJsonPath('state.phase', 'guess');

        // Agents can't end the turn before a guess; enemy can't flag.
        $this->act($code, $host, ['type' => 'end'])->assertStatus(422)->assertJson(['error' => 'needGuess']);
        $this->act($code, $agB, ['type' => 'flag', 'i' => 0])->assertStatus(422);

        $red = $board->search(fn ($t) => $t['c'] === 'r');
        $this->act($code, $host, ['type' => 'flag', 'i' => $red])->assertOk()->assertJsonPath('state.game.flags', [$red]);
        $res = $this->act($code, $host, ['type' => 'submit'])->assertOk()->json('state.game');
        $this->assertTrue($res['tiles'][$red]['rev']);
        $this->assertSame('r', $res['tiles'][$red]['c']);
        $this->assertSame(1, $res['guessed']);

        $this->act($code, $host, ['type' => 'end'])->assertOk()->assertJsonPath('state.game.turn', 'b');
    }

    public function test_players_own_words_go_on_the_board_and_stay_private(): void
    {
        [$code, $host] = $this->create();
        $b = $this->join($code, 'Aina');
        $this->act($code, $host, ['type' => 'settings', 'own' => true])->assertOk();
        $this->act($code, $b, ['type' => 'word.add', 'word' => 'roti john'])->assertOk();
        $this->act($code, $host, ['type' => 'word.add', 'word' => 'Roti John'])->assertStatus(422)->assertJson(['error' => 'ownDup']);
        $this->act($code, $host, ['type' => 'word.add', 'word' => 'abc123'])->assertStatus(422);

        $hostView = $this->poll($code, $host);
        $this->assertSame([], $hostView['me']['words']);
        $this->assertSame(1, $hostView['wordsTotal']);
        $this->assertStringNotContainsString('Roti john', json_encode($hostView));

        $tiles = $this->act($code, $host, ['type' => 'start'])->json('state.game.tiles');
        $this->assertContains('Roti john', array_column($tiles, 'w'));
    }

    public function test_bots_play_a_whole_game_through_polling(): void
    {
        [$code, $host] = $this->create();   // host stays a spectator: all four seats are bots
        $this->act($code, $host, ['type' => 'start'])->assertOk();

        $t = Carbon::now();
        for ($i = 0; $i < 600; $i++) {
            Carbon::setTestNow($t->addMilliseconds(1300));
            $state = $this->poll($code, $host);
            if ($state['phase'] === 'over') {
                break;
            }
        }
        Carbon::setTestNow();

        $this->assertSame('over', $state['phase']);
        $this->assertContains($state['game']['winner'], ['r', 'b']);
        $this->assertSame(1, array_sum($state['score']));
        $this->assertTrue(collect($state['game']['tiles'])->every(fn ($t) => $t['c'] !== null));
    }

    public function test_bot_covers_a_spymaster_who_went_away(): void
    {
        [$code, $host] = $this->create();
        $spy = $this->join($code, 'Spy');
        $this->act($code, $spy, ['type' => 'seat', 'team' => 'r', 'role' => 'spy']);
        $this->act($code, $spy, ['type' => 'seat', 'team' => 'b', 'role' => 'spy'])->assertOk();
        $this->act($code, $host, ['type' => 'start']);

        $state = Room::first()->state;
        $state['turn'] = 'b';
        Room::first()->update(['state' => $state]);
        $this->assertSame('human', $this->poll($code, $host)['game']['actor']);

        Carbon::setTestNow(now()->addSeconds(120));
        $this->poll($code, $host);
        Carbon::setTestNow(now()->addSeconds(3));
        $view = $this->poll($code, $host);
        Carbon::setTestNow();

        $this->assertSame('guess', $view['phase']);
        $this->assertSame('bot', $view['game']['clue']['by']);
    }

    public function test_engine_kantoi_loses_immediately(): void
    {
        $e = new Engine(Engine::blank(), ['r' => ['spy' => true, 'ag' => true], 'b' => ['spy' => true, 'ag' => true]], 0);
        $e->deal(WordBank::deal());
        $kantoi = collect($e->s['tiles'])->search(fn ($t) => $t['c'] === 'x');
        $e->giveClue('zzqx', 1);
        $e->toggleFlag($kantoi);
        $e->submitFlags();

        $this->assertSame('over', $e->s['phase']);
        $this->assertSame('kantoi', $e->s['reason']);
        $this->assertSame(Engine::other($e->s['loser']), $e->s['winner']);
    }
}
