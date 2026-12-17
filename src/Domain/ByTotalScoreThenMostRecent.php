<?php

declare(strict_types=1);

namespace LiveScoreboard\Domain;

/**
 * The task's summary rule: total score descending; on a tie,
 * the most recently started game (higher sequence) comes first.
 */
final class ByTotalScoreThenMostRecent implements GameOrder
{
    public function sort(array $games): array
    {
        usort(
            $games,
            static fn(Game $a, Game $b): int => [$b->score->total(), $b->sequence] <=> [$a->score->total(), $a->sequence],
        );

        return $games;
    }
}
