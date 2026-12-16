<?php

declare(strict_types=1);

namespace LiveScoreboard\Tests\Domain;

use LiveScoreboard\Domain\Team;
use LiveScoreboard\Domain\TeamCode;
use PHPUnit\Framework\TestCase;

final class TeamTest extends TestCase
{
    public function testHoldsCodeAndName(): void
    {
        $team = new Team(TeamCode::fromString('MEX'), 'Mexico');

        self::assertSame('MEX', $team->code->value);
        self::assertSame('Mexico', $team->name);
    }

    public function testRejectsBlankName(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Team(TeamCode::fromString('MEX'), '  ');
    }
}
