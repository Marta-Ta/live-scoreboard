<?php

declare(strict_types=1);

namespace LiveScoreboard\Domain;

/**
 * Ordering policy for the summary.
 */
interface GameOrder
{
    /**
     * @param list<Game> $games
     *
     * @return list<Game>
     */
    public function sort(array $games): array;
}
