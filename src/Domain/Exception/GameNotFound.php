<?php

declare(strict_types=1);

namespace LiveScoreboard\Domain\Exception;

use LiveScoreboard\Domain\TeamCode;

final class GameNotFound extends \DomainException implements ScoreboardException
{
    public static function between(TeamCode $home, TeamCode $away): self
    {
        return new self(sprintf('There is no live game %s (home) - %s (away).', $home->value, $away->value));
    }
}
