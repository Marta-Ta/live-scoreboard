<?php

declare(strict_types=1);

namespace LiveScoreboard\Domain\Exception;

use LiveScoreboard\Domain\TeamCode;

/**
 * Raised by a repository when the pair is already stored: the storage-level guard
 * behind the Scoreboard's own checks (e.g. a unique constraint hit by a concurrent start).
 */
final class GameAlreadyLive extends \DomainException implements ScoreboardException
{
    public static function between(TeamCode $home, TeamCode $away): self
    {
        return new self(sprintf('Game %s (home) - %s (away) is already live.', $home->value, $away->value));
    }
}
