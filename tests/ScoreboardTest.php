<?php

declare(strict_types=1);

namespace LiveScoreboard\Tests;

use LiveScoreboard\Domain\Exception\GameNotFound;
use LiveScoreboard\Domain\Exception\InvalidScore;
use LiveScoreboard\Domain\Exception\SameTeam;
use LiveScoreboard\Domain\Exception\ScoreboardException;
use LiveScoreboard\Domain\Exception\TeamAlreadyPlaying;
use LiveScoreboard\Domain\Exception\UnknownTeam;
use LiveScoreboard\Domain\GameOrder;
use LiveScoreboard\GameView;
use LiveScoreboard\Infrastructure\InMemoryGameRepository;
use LiveScoreboard\Infrastructure\WorldCupTeams;
use LiveScoreboard\Scoreboard;
use PHPUnit\Framework\TestCase;

final class ScoreboardTest extends TestCase
{
    private Scoreboard $board;

    protected function setUp(): void
    {
        $this->board = new Scoreboard(WorldCupTeams::catalog(), new InMemoryGameRepository());
    }

    public function testStartedGameIsLiveAtNilNil(): void
    {
        $this->board->startGame('MEX', 'CAN');

        self::assertEquals(
            [new GameView('MEX', 'Mexico', 0, 'CAN', 'Canada', 0)],
            $this->board->liveGames(),
        );
    }

    public function testSummaryMatchesTaskExample(): void
    {
        $this->startWithScore('MEX', 'CAN', 0, 5);
        $this->startWithScore('ESP', 'BRA', 10, 2);
        $this->startWithScore('GER', 'FRA', 2, 2);
        $this->startWithScore('URU', 'ITA', 6, 6);
        $this->startWithScore('ARG', 'AUS', 3, 1);

        self::assertSame(
            [
                'Uruguay 6 - Italy 6',
                'Spain 10 - Brazil 2',
                'Mexico 0 - Canada 5',
                'Argentina 3 - Australia 1',
                'Germany 2 - France 2',
            ],
            self::lines($this->board->summary()),
        );
        self::assertSame(
            [
                'Mexico 0 - Canada 5',
                'Spain 10 - Brazil 2',
                'Germany 2 - France 2',
                'Uruguay 6 - Italy 6',
                'Argentina 3 - Australia 1',
            ],
            self::lines($this->board->liveGames()),
        );
    }

    public function testRejectsUnknownTeam(): void
    {
        $this->expectException(UnknownTeam::class);

        $this->board->startGame('MEX', 'XXX');
    }

    public function testUpdateWithUnknownTeamIsUnknownTeam(): void
    {
        $this->expectException(UnknownTeam::class);

        $this->board->updateScore('XXX', 'CAN', 1, 0);
    }

    public function testFinishWithUnknownTeamIsUnknownTeam(): void
    {
        $this->expectException(UnknownTeam::class);

        $this->board->finishGame('MEX', 'XXX');
    }

    public function testRejectsSameTeam(): void
    {
        $this->expectException(SameTeam::class);

        $this->board->startGame('MEX', 'mex');
    }

    public function testCannotStartGameForTeamPlayingHomeElsewhere(): void
    {
        $this->board->startGame('MEX', 'CAN');

        $this->expectException(TeamAlreadyPlaying::class);

        $this->board->startGame('ESP', 'MEX');
    }

    public function testCannotStartGameForTeamPlayingAwayElsewhere(): void
    {
        $this->board->startGame('MEX', 'CAN');

        $this->expectException(TeamAlreadyPlaying::class);

        $this->board->startGame('CAN', 'ESP');
    }

    public function testUpdateWithSwappedSidesIsGameNotFound(): void
    {
        $this->board->startGame('MEX', 'CAN');

        $this->expectException(GameNotFound::class);

        $this->board->updateScore('CAN', 'MEX', 1, 0);
    }

    public function testScoreCanBeLowered(): void
    {
        $this->startWithScore('MEX', 'CAN', 2, 1);

        $this->board->updateScore('MEX', 'CAN', 1, 1); // VAR correction

        self::assertSame(['Mexico 1 - Canada 1'], self::lines($this->board->liveGames()));
    }

    public function testSameScoreAgainIsAllowed(): void
    {
        $this->startWithScore('MEX', 'CAN', 2, 1);

        $this->board->updateScore('MEX', 'CAN', 2, 1);

        self::assertSame(['Mexico 2 - Canada 1'], self::lines($this->board->liveGames()));
    }

    public function testUpdateOfUnknownGameThrows(): void
    {
        $this->expectException(GameNotFound::class);

        $this->board->updateScore('MEX', 'CAN', 1, 0);
    }

    public function testFinishOfUnknownGameThrows(): void
    {
        $this->expectException(GameNotFound::class);

        $this->board->finishGame('MEX', 'CAN');
    }

    public function testFinishRemovesGameFromLiveGamesAndSummary(): void
    {
        $this->board->startGame('MEX', 'CAN');
        $this->board->startGame('ESP', 'BRA');

        $this->board->finishGame('MEX', 'CAN');

        self::assertSame(['Spain 0 - Brazil 0'], self::lines($this->board->liveGames()));
        self::assertSame(['Spain 0 - Brazil 0'], self::lines($this->board->summary()));
    }

    public function testFinishedGameFreesItsTeams(): void
    {
        $this->board->startGame('MEX', 'CAN');
        $this->board->finishGame('MEX', 'CAN');

        $this->board->startGame('CAN', 'ESP');

        self::assertSame(['Canada 0 - Spain 0'], self::lines($this->board->liveGames()));
    }

    public function testFinishedPairingCanBeRestartedAndCountsAsNewest(): void
    {
        $this->board->startGame('MEX', 'CAN');
        $this->board->startGame('ESP', 'BRA');
        $this->board->finishGame('MEX', 'CAN');

        $this->board->startGame('MEX', 'CAN');

        self::assertSame(
            ['MEX', 'ESP'],
            array_map(static fn(GameView $view): string => $view->homeCode, $this->board->summary()),
        );
    }

    public function testFailedOperationsLeaveBoardUnchanged(): void
    {
        $this->startWithScore('MEX', 'CAN', 1, 0);
        $before = $this->board->liveGames();

        $attempts = [
            fn() => $this->board->updateScore('MEX', 'CAN', -1, 0),
            fn() => $this->board->startGame('MEX', 'ESP'),
            fn() => $this->board->startGame('XXX', 'ESP'),
            fn() => $this->board->startGame('ESP', 'ESP'),
            fn() => $this->board->finishGame('CAN', 'MEX'),
        ];

        foreach ($attempts as $i => $attempt) {
            try {
                $attempt();
                self::fail(sprintf('Attempt #%d should have been rejected.', $i));
            } catch (ScoreboardException) {
                self::assertEquals($before, $this->board->liveGames(), sprintf('Attempt #%d changed the board.', $i));
            }
        }
    }

    public function testNegativeScoreIsInvalidScore(): void
    {
        $this->board->startGame('MEX', 'CAN');

        $this->expectException(InvalidScore::class);

        $this->board->updateScore('MEX', 'CAN', 0, -1);
    }

    public function testHighestScoresKeepSummaryWorking(): void
    {
        $this->startWithScore('MEX', 'CAN', 300, 300);
        $this->startWithScore('ESP', 'BRA', 1, 0);

        self::assertSame(['Mexico 300 - Canada 300', 'Spain 1 - Brazil 0'], self::lines($this->board->summary()));
    }

    public function testOverflowingScoreIsRejectedAndBoardStaysReadable(): void
    {
        $this->startWithScore('MEX', 'CAN', 1, 0);

        try {
            $this->board->updateScore('MEX', 'CAN', PHP_INT_MAX, 1);
            self::fail('Overflowing score should have been rejected.');
        } catch (InvalidScore) {
        }

        self::assertSame(['Mexico 1 - Canada 0'], self::lines($this->board->summary()));
    }

    public function testSummaryUsesInjectedOrder(): void
    {
        $startOrder = new class implements GameOrder {
            public function sort(array $games): array
            {
                return $games;
            }
        };
        $board = new Scoreboard(WorldCupTeams::catalog(), new InMemoryGameRepository(), $startOrder);
        $board->startGame('MEX', 'CAN');
        $board->startGame('ESP', 'BRA');
        $board->updateScore('ESP', 'BRA', 1, 0);

        self::assertSame(['Mexico 0 - Canada 0', 'Spain 1 - Brazil 0'], self::lines($board->summary()));
    }

    public function testCodesAreCaseInsensitive(): void
    {
        $this->board->startGame('mex', ' can ');
        $this->board->updateScore('Mex', 'CAN', 1, 0);

        $this->board->finishGame('MEX', 'CAN');

        self::assertSame([], $this->board->liveGames());
    }

    private function startWithScore(string $home, string $away, int $homeScore, int $awayScore): void
    {
        $this->board->startGame($home, $away);
        $this->board->updateScore($home, $away, $homeScore, $awayScore);
    }

    /**
     * @param list<GameView> $views
     *
     * @return list<string>
     */
    private static function lines(array $views): array
    {
        return array_map(
            static fn(GameView $v): string => "{$v->homeName} {$v->homeScore} - {$v->awayName} {$v->awayScore}",
            $views,
        );
    }
}
