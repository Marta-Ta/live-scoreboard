<?php

declare(strict_types=1);

namespace LiveScoreboard;

/**
 * Read-only snapshot of a live game, safe to hand out to callers.
 */
final readonly class GameView
{
    public function __construct(
        public string $homeCode,
        public string $homeName,
        public int $homeScore,
        public string $awayCode,
        public string $awayName,
        public int $awayScore,
    ) {}
}
