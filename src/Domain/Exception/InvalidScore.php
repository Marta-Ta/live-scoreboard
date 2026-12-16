<?php

declare(strict_types=1);

namespace LiveScoreboard\Domain\Exception;

final class InvalidScore extends \InvalidArgumentException implements ScoreboardException
{
    public static function negative(int $home, int $away): self
    {
        return new self(sprintf('Score cannot be negative, got %d - %d.', $home, $away));
    }
}
