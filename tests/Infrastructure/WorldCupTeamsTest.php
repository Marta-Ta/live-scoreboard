<?php

declare(strict_types=1);

namespace LiveScoreboard\Tests\Infrastructure;

use LiveScoreboard\Domain\Team;
use LiveScoreboard\Domain\TeamCode;
use LiveScoreboard\Infrastructure\WorldCupTeams;
use PHPUnit\Framework\TestCase;

final class WorldCupTeamsTest extends TestCase
{
    public function testHas48UniqueTeams(): void
    {
        $codes = array_map(static fn(Team $team): string => $team->code->value, WorldCupTeams::catalog()->all());

        self::assertCount(48, $codes);
        self::assertCount(48, array_unique($codes));
    }

    public function testContainsAllTeamsFromTaskExample(): void
    {
        $catalog = WorldCupTeams::catalog();
        $expected = [
            'MEX' => 'Mexico', 'CAN' => 'Canada', 'ESP' => 'Spain', 'BRA' => 'Brazil',
            'GER' => 'Germany', 'FRA' => 'France', 'URU' => 'Uruguay', 'ITA' => 'Italy',
            'ARG' => 'Argentina', 'AUS' => 'Australia',
        ];

        foreach ($expected as $code => $name) {
            self::assertSame($name, $catalog->get(TeamCode::fromString($code))->name);
        }
    }
}
