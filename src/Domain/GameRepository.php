<?php

declare(strict_types=1);

namespace LiveScoreboard\Domain;

use LiveScoreboard\Domain\Exception\GameAlreadyLive;

/**
 * Storage of live games. Games are identified by the ordered pair (home, away).
 */
interface GameRepository
{
    /**
     * Monotonic start-order number for a new game. Gaps are allowed.
     */
    public function nextSequence(): int;

    /**
     * @throws GameAlreadyLive when a game with the same pair is already stored
     */
    public function add(Game $game): void;

    /**
     * Persists changes of an already stored game. Changes made to a Game
     * obtained from find()/all() are not stored until this is called.
     */
    public function save(Game $game): void;

    public function find(TeamCode $home, TeamCode $away): ?Game;

    public function isTeamPlaying(TeamCode $team): bool;

    public function remove(Game $game): void;

    /**
     * @return list<Game> in start order (sequence ascending)
     */
    public function all(): array;
}
