<?php

declare(strict_types=1);

namespace LiveScoreboard\Domain;

use LiveScoreboard\Domain\Exception\SameTeam;

/**
 * A live game. Identified by the ordered pair (home, away);
 * the sequence number records start order for the summary tie-break.
 */
final class Game
{
    public private(set) Score $score;

    public function __construct(
        public readonly TeamCode $home,
        public readonly TeamCode $away,
        public readonly int $sequence,
    ) {
        if ($home->equals($away)) {
            throw SameTeam::on($home);
        }

        $this->score = Score::zero();
    }

    public function updateScore(Score $score): void
    {
        $this->score = $score;
    }

    public function involves(TeamCode $team): bool
    {
        return $this->home->equals($team) || $this->away->equals($team);
    }
}
