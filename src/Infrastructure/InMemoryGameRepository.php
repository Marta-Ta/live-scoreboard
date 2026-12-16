<?php

declare(strict_types=1);

namespace LiveScoreboard\Infrastructure;

use LiveScoreboard\Domain\Game;
use LiveScoreboard\Domain\GameRepository;
use LiveScoreboard\Domain\TeamCode;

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
            throw new \LogicException(sprintf('Game %s is already stored.', $key));
        }

        $this->games[$key] = $game;
    }

    public function save(Game $game): void
    {
        // Objects are held by reference in memory; a persistent store would write here.
        $this->games[self::key($game->home, $game->away)] = $game;
    }

    public function find(TeamCode $home, TeamCode $away): ?Game
    {
        return $this->games[self::key($home, $away)] ?? null;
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
        $games = array_values($this->games);
        usort($games, static fn(Game $a, Game $b): int => $a->sequence <=> $b->sequence);

        return $games;
    }

    private static function key(TeamCode $home, TeamCode $away): string
    {
        return $home->value . '-' . $away->value;
    }
}
