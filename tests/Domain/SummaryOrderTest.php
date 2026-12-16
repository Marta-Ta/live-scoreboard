<?php

declare(strict_types=1);

namespace LiveScoreboard\Tests\Domain;

use LiveScoreboard\Domain\Game;
use LiveScoreboard\Domain\Score;
use LiveScoreboard\Domain\SummaryOrder;
use LiveScoreboard\Domain\TeamCode;
use PHPUnit\Framework\TestCase;

final class SummaryOrderTest extends TestCase
{
    public function testSortsByTotalDescending(): void
    {
        $low = self::game('MEX', 'CAN', 1, 1, 0);
        $high = self::game('ESP', 'BRA', 2, 3, 2);

        self::assertSame([$high, $low], (new SummaryOrder())->sort([$low, $high]));
    }

    public function testTieGoesToMostRecentlyStarted(): void
    {
        $older = self::game('MEX', 'CAN', 1, 2, 2);
        $newer = self::game('ESP', 'BRA', 2, 4, 0);

        self::assertSame([$newer, $older], (new SummaryOrder())->sort([$older, $newer]));
    }

    public function testDoesNotModifyInput(): void
    {
        $low = self::game('MEX', 'CAN', 1, 0, 0);
        $high = self::game('ESP', 'BRA', 2, 1, 0);
        $input = [$low, $high];

        (new SummaryOrder())->sort($input);

        self::assertSame([$low, $high], $input);
    }

    public function testMatchesTaskExample(): void
    {
        $games = [
            self::game('MEX', 'CAN', 1, 0, 5),
            self::game('ESP', 'BRA', 2, 10, 2),
            self::game('GER', 'FRA', 3, 2, 2),
            self::game('URU', 'ITA', 4, 6, 6),
            self::game('ARG', 'AUS', 5, 3, 1),
        ];

        $sorted = (new SummaryOrder())->sort($games);

        self::assertSame(
            ['URU', 'ESP', 'MEX', 'ARG', 'GER'],
            array_map(static fn(Game $game): string => $game->home->value, $sorted),
        );
    }

    private static function game(string $home, string $away, int $sequence, int $homeScore, int $awayScore): Game
    {
        $game = new Game(TeamCode::fromString($home), TeamCode::fromString($away), $sequence);
        $game->updateScore(new Score($homeScore, $awayScore));

        return $game;
    }
}
