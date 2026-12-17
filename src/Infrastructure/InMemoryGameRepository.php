<?php

declare(strict_types=1);

namespace LiveScoreboard\Infrastructure;

use LiveScoreboard\Domain\Exception\GameAlreadyLive;
use LiveScoreboard\Domain\Game;
use LiveScoreboard\Domain\GameRepository;
use LiveScoreboard\Domain\TeamCode;

/**
 * Stores and hands out copies, like a real database would: a change to a Game
 * is visible to later reads only after save(). This keeps callers honest about
 * calling save() when the storage is swapped for a persistent one.
 */
final class InMemoryGameRepository implements GameRepository
{
    /** @var array<string, Game> */
    private array $games = [];

    private int $lastSequence = 0;

    public function nextSequence(): int
    {
        return ++$this->lastSequence;
    }

    public function add(Game $game): void
    {
        $key = self::key($game->home, $game->away);

        if (isset($this->games[$key])) {
            throw GameAlreadyLive::between($game->home, $game->away);
        }

        $this->games[$key] = clone $game;
    }

    public function save(Game $game): void
    {
        $this->games[self::key($game->home, $game->away)] = clone $game;
    }

    public function find(TeamCode $home, TeamCode $away): ?Game
    {
        $game = $this->games[self::key($home, $away)] ?? null;

        return $game === null ? null : clone $game;
    }

    public function isTeamPlaying(TeamCode $team): bool
    {
        foreach ($this->games as $game) {
            if ($game->involves($team)) {
                return true;
            }
        }

        return false;
    }

    public function remove(Game $game): void
    {
        unset($this->games[self::key($game->home, $game->away)]);
    }

    public function all(): array
    {
        $games = array_map(static fn(Game $game): Game => clone $game, array_values($this->games));
        usort($games, static fn(Game $a, Game $b): int => $a->sequence <=> $b->sequence);

        return $games;
    }

    private static function key(TeamCode $home, TeamCode $away): string
    {
        return $home->value . '-' . $away->value;
    }
}
