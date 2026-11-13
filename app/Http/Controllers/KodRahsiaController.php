<?php

namespace App\Http\Controllers;

use App\Models\KodRahsia\Player;
use App\Models\KodRahsia\Room;
use App\Services\KodRahsia\Engine;
use App\Services\KodRahsia\GameError;
use App\Services\KodRahsia\Rooms;
use App\Services\KodRahsia\WordBank;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class KodRahsiaController extends Controller
{
    public function __construct(private Rooms $rooms) {}

    public function index(?string $code = null): View
    {
        return view('kod-rahsia.index', ['code' => $code ? strtoupper($code) : null]);
    }

    public function create(Request $request): JsonResponse
    {
        return $this->guard(function () use ($request) {
            [$room, $player, $token] = $this->rooms->create((string) $request->input('name', ''));

            return response()->json(['token' => $token, 'state' => $this->rooms->view($room->fresh(), $player)], 201);
        });
    }

    public function join(Request $request, string $code): JsonResponse
    {
        return $this->guard(function () use ($request, $code) {
            $room = $this->roomOrFail($code);
            if ($me = $this->rooms->findPlayer($room, $request->header('X-KR-Token'))) {
                return response()->json(['token' => $request->header('X-KR-Token'), 'state' => $this->rooms->view($room, $me)]);
            }
            [$player, $token] = $this->rooms->join($room, (string) $request->input('name', ''));

            return response()->json(['token' => $token, 'state' => $this->rooms->view($room->fresh(), $player)], 201);
        });
    }

    public function show(Request $request, string $code): JsonResponse
    {
        return $this->guard(function () use ($request, $code) {
            $room = $this->roomOrFail($code);
            $me = $this->rooms->findPlayer($room, $request->header('X-KR-Token'));
            if ($me) {
                $this->rooms->touch($me);
            }
            $this->rooms->tick($room);

            return response()->json(['state' => $this->rooms->view($room, $me)]);
        });
    }

    public function action(Request $request, string $code): JsonResponse
    {
        return $this->guard(function () use ($request, $code) {
            $room = $this->roomOrFail($code);
            $me = $this->rooms->findPlayer($room, $request->header('X-KR-Token'));
            if (! $me) {
                throw new GameError('notInRoom');
            }
            $this->rooms->touch($me);
            $type = (string) $request->input('type');

            if ($type === 'leave') {
                $me->delete();
                $room->increment('version');

                return response()->json(['state' => null]);
            }

            $this->rooms->mutate($room, function (Engine $engine, Room $room, Collection $players) use ($type, $request, $me) {
                $me = $players->firstWhere('id', $me->id) ?? $me;
                $isHost = $this->rooms->hostId($room, $players) === $me->id;

                match ($type) {
                    'seat' => $this->rooms->takeSeat($me, $players, $request->input('team'), $request->input('role')),
                    'rename' => $me->fill(['name' => $this->rooms->cleanName((string) $request->input('name'))])->save(),
                    'word.add' => $this->rooms->addWord($me, $players, (string) $request->input('word')),
                    'word.remove' => $this->rooms->removeWord($me, (string) $request->input('word')),
                    'settings' => $this->hostOnly($isHost, fn () => $room->settings = ['own' => (bool) $request->boolean('own')]),
                    'start' => $this->hostOnly($isHost, function () use ($engine, $room, $players) {
                        if ($engine->inGame()) {
                            throw new GameError('badPhase');
                        }
                        $own = ($room->settings['own'] ?? false) ? $this->rooms->roomWords($players) : [];
                        $engine->deal(WordBank::deal($own));
                    }),
                    'lobby' => $this->hostOnly($isHost, fn () => $engine->backToLobby()),
                    'clue' => $this->asSeat($me, $engine, 'spy', fn () => $engine->giveClue((string) $request->input('word'), (int) $request->input('n'))),
                    'flag' => $this->asSeat($me, $engine, 'ag', fn () => $engine->toggleFlag((int) $request->input('i'))),
                    'submit' => $this->asSeat($me, $engine, 'ag', fn () => $engine->submitFlags()),
                    'end' => $this->asSeat($me, $engine, 'ag', fn () => $engine->humanEndTurn()),
                    default => throw new GameError('badAction'),
                };
            });

            return response()->json(['state' => $this->rooms->view($room->fresh(), $me->fresh())]);
        });
    }

    private function hostOnly(bool $isHost, callable $fn): void
    {
        if (! $isHost) {
            throw new GameError('notHost');
        }
        $fn();
    }

    private function asSeat(Player $me, Engine $engine, string $role, callable $fn): void
    {
        if (! $engine->inGame() || $me->team !== $engine->s['turn'] || $me->role !== $role) {
            throw new GameError('notYourTurn');
        }
        $fn();
    }

    private function roomOrFail(string $code): Room
    {
        return $this->rooms->findRoom($code) ?? throw new GameError('noRoom');
    }

    private function guard(callable $fn): JsonResponse
    {
        try {
            return $fn();
        } catch (GameError $e) {
            return response()->json(['error' => $e->getMessage()], $e->getMessage() === 'noRoom' ? 404 : 422);
        }
    }
}
