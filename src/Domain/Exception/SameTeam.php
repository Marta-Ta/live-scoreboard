<?php

declare(strict_types=1);

namespace LiveScoreboard\Domain\Exception;

use LiveScoreboard\Domain\TeamCode;

final class SameTeam extends \DomainException implements ScoreboardException
{
    public static function on(TeamCode $team): self
    {
        return new self(sprintf('Team %s cannot play against itself.', $team->value));
    }
}
