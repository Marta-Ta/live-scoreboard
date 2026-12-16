<?php

declare(strict_types=1);

namespace LiveScoreboard\Infrastructure;

use LiveScoreboard\Domain\Exception\UnknownTeam;
use LiveScoreboard\Domain\Team;
use LiveScoreboard\Domain\TeamCatalog;
use LiveScoreboard\Domain\TeamCode;

final class InMemoryTeamCatalog implements TeamCatalog
{
    /** @var array<string, Team> */
    private array $teams = [];

    public function __construct(Team ...$teams)
    {
        foreach ($teams as $team) {
            if (isset($this->teams[$team->code->value])) {
                throw new \InvalidArgumentException(sprintf('Duplicate team code %s.', $team->code->value));
            }

            $this->teams[$team->code->value] = $team;
        }
    }

    public function get(TeamCode $code): Team
    {
        return $this->teams[$code->value] ?? throw UnknownTeam::withCode($code);
    }

    public function all(): array
    {
        return array_values($this->teams);
    }
}
