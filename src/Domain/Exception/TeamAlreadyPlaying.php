<?php

declare(strict_types=1);

namespace LiveScoreboard\Domain\Exception;

use LiveScoreboard\Domain\TeamCode;

final class TeamAlreadyPlaying extends \DomainException implements ScoreboardException
{
    public static function team(TeamCode $team): self
    {
        return new self(sprintf('Team %s is already playing a live game.', $team->value));
    }
}
