<?php

declare(strict_types=1);

namespace LiveScoreboard\Tests\Domain;

use LiveScoreboard\Domain\Exception\SameTeam;
use LiveScoreboard\Domain\Game;
use LiveScoreboard\Domain\Score;
use LiveScoreboard\Domain\TeamCode;
use PHPUnit\Framework\TestCase;

final class GameTest extends TestCase
{
    public function testStartsAtNilNil(): void
    {
        $game = new Game(TeamCode::fromString('MEX'), TeamCode::fromString('CAN'), 1);

        self::assertEquals(Score::zero(), $game->score);
        self::assertSame('MEX', $game->home->value);
        self::assertSame('CAN', $game->away->value);
        self::assertSame(1, $game->sequence);
    }

    public function testRejectsSameTeam(): void
    {
        $this->expectException(SameTeam::class);

        new Game(TeamCode::fromString('MEX'), TeamCode::fromString('mex'), 1);
    }

    public function testUpdateScoreReplacesScore(): void
    {
        $game = new Game(TeamCode::fromString('ESP'), TeamCode::fromString('BRA'), 1);

        $game->updateScore(new Score(10, 2));
        $game->updateScore(new Score(9, 2)); // VAR correction

        self::assertEquals(new Score(9, 2), $game->score);
    }

    public function testInvolvesBothSidesOnly(): void
    {
        $game = new Game(TeamCode::fromString('MEX'), TeamCode::fromString('CAN'), 1);

        self::assertTrue($game->involves(TeamCode::fromString('MEX')));
        self::assertTrue($game->involves(TeamCode::fromString('CAN')));
        self::assertFalse($game->involves(TeamCode::fromString('ESP')));
    }
}
