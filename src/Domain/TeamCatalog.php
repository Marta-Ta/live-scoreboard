<?php

declare(strict_types=1);

namespace LiveScoreboard\Domain;

use LiveScoreboard\Domain\Exception\UnknownTeam;

/**
 * Dictionary of known teams: the single source of display names.
 */
interface TeamCatalog
{
    /**
     * @throws UnknownTeam
     */
    public function get(TeamCode $code): Team;

    /**
     * @return list<Team>
     */
    public function all(): array;
}
