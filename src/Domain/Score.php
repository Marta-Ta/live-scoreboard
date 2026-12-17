<?php

declare(strict_types=1);

namespace LiveScoreboard\Domain;

use LiveScoreboard\Domain\Exception\InvalidScore;

/**
 * Absolute score of a game. Each side is limited to 0..MAX: a deliberately generous
 * bound (even basketball would fit) that catches typos and keeps totals far from overflow.
 */
final readonly class Score
{
    public const int MAX = 300;

    public function __construct(
        public int $home,
        public int $away,
    ) {
        if ($home < 0 || $away < 0 || $home > self::MAX || $away > self::MAX) {
            throw InvalidScore::outOfRange($home, $away, self::MAX);
        }
    }

    public static function zero(): self
    {
        return new self(0, 0);
    }

    public function total(): int
    {
        return $this->home + $this->away;
    }
}
