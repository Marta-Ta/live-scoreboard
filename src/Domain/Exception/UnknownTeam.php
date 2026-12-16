<?php

declare(strict_types=1);

namespace LiveScoreboard\Domain\Exception;

use LiveScoreboard\Domain\TeamCode;

final class UnknownTeam extends \DomainException implements ScoreboardException
{
    public static function withCode(TeamCode $code): self
    {
        return new self(sprintf('Unknown team %s.', $code->value));
    }
}
