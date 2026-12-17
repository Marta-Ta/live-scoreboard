<?php

declare(strict_types=1);

namespace LiveScoreboard\Domain\Exception;

final class InvalidScore extends \InvalidArgumentException implements ScoreboardException
{
    public static function outOfRange(int $home, int $away, int $max): self
    {
        return new self(sprintf('Each side of the score must be between 0 and %d, got %d - %d.', $max, $home, $away));
    }
}
