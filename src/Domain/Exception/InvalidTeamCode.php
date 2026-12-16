<?php

declare(strict_types=1);

namespace LiveScoreboard\Domain\Exception;

final class InvalidTeamCode extends \InvalidArgumentException implements ScoreboardException
{
    public static function fromInput(string $code): self
    {
        return new self(sprintf('Team code must be exactly 3 letters A-Z, got "%s".', $code));
    }
}
