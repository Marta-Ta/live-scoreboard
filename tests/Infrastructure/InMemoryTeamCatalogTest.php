<?php

declare(strict_types=1);

namespace LiveScoreboard\Tests\Infrastructure;

use LiveScoreboard\Domain\Exception\UnknownTeam;
use LiveScoreboard\Domain\Team;
use LiveScoreboard\Domain\TeamCode;
use LiveScoreboard\Infrastructure\InMemoryTeamCatalog;
use PHPUnit\Framework\TestCase;

final class InMemoryTeamCatalogTest extends TestCase
{
    public function testGetReturnsTeamByCode(): void
    {
        $catalog = new InMemoryTeamCatalog(
            new Team(TeamCode::fromString('MEX'), 'Mexico'),
            new Team(TeamCode::fromString('CAN'), 'Canada'),
        );

        self::assertSame('Canada', $catalog->get(TeamCode::fromString('CAN'))->name);
    }

    public function testGetUnknownCodeThrows(): void
    {
        $catalog = new InMemoryTeamCatalog(new Team(TeamCode::fromString('MEX'), 'Mexico'));

        $this->expectException(UnknownTeam::class);

        $catalog->get(TeamCode::fromString('XXX'));
    }

    public function testRejectsDuplicateCodes(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new InMemoryTeamCatalog(
            new Team(TeamCode::fromString('MEX'), 'Mexico'),
            new Team(TeamCode::fromString('MEX'), 'México'),
        );
    }

    public function testAllPreservesOrder(): void
    {
        $catalog = new InMemoryTeamCatalog(
            new Team(TeamCode::fromString('MEX'), 'Mexico'),
            new Team(TeamCode::fromString('CAN'), 'Canada'),
            new Team(TeamCode::fromString('ESP'), 'Spain'),
        );

        self::assertSame(
            ['MEX', 'CAN', 'ESP'],
            array_map(static fn(Team $team): string => $team->code->value, $catalog->all()),
        );
    }
}
