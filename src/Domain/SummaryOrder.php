<?php

declare(strict_types=1);

namespace LiveScoreboard\Domain;

/**
 * Summary ordering rule: total score descending; on a tie,
 * the most recently started game (higher sequence) comes first.
 */
final class SummaryOrder
{
    /**
     * @param list<Game> $games
     *
     * @return list<Game>
     */
    public function sort(array $games): array
    {
        usort(
            $games,
            static fn(Game $a, Game $b): int => [$b->score->total(), $b->sequence] <=> [$a->score->total(), $a->sequence],
        );

        return $games;
    }
}
