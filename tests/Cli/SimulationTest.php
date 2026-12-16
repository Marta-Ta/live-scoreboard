<?php

declare(strict_types=1);

namespace LiveScoreboard\Tests\Cli;

use LiveScoreboard\Cli\GameFormatter;
use LiveScoreboard\Cli\Simulation;
use LiveScoreboard\GameView;
use LiveScoreboard\Infrastructure\InMemoryGameRepository;
use LiveScoreboard\Infrastructure\WorldCupTeams;
use LiveScoreboard\Scoreboard;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

final class SimulationTest extends TestCase
{
    public function testLogsEveryGoalAndSpendsTheWholeBudget(): void
    {
        [$output, $board, $sleeper] = $this->simulate(seed: 42, games: 4, updates: 12, delayMs: 250);

        $logLines = array_values(array_filter(
            explode("\n", $output),
            static fn(string $line): bool => str_starts_with($line, '['),
        ));
        self::assertCount(12, $logLines);
        foreach ($logLines as $line) {
            self::assertMatchesRegularExpression('/^\[\s*\d+\/12\] [A-Z]{3} \d+ - \d+ [A-Z]{3}$/', $line);
        }

        self::assertCount(4, $board->liveGames());
        self::assertSame(12, array_sum(array_map(
            static fn(GameView $v): int => $v->homeScore + $v->awayScore,
            $board->summary(),
        )));
        self::assertSame(array_fill(0, 12, 250), $sleeper->calls);
    }

    public function testPrintsLiveGamesThenSummary(): void
    {
        [$output, $board] = $this->simulate(seed: 7, games: 3, updates: 8, delayMs: 0);
        $formatter = new GameFormatter();

        $expectedTail = "\nLive games (start order)\n";
        foreach ($board->liveGames() as $i => $view) {
            $expectedTail .= sprintf("%d. %s\n", $i + 1, $formatter->full($view));
        }
        $expectedTail .= "\nSummary\n";
        foreach ($board->summary() as $i => $view) {
            $expectedTail .= sprintf("%d. %s\n", $i + 1, $formatter->full($view));
        }

        self::assertStringEndsWith($expectedTail, $output);
    }

    public function testSameSeedGivesSameRun(): void
    {
        [$first] = $this->simulate(seed: 123, games: 5, updates: 20, delayMs: 0);
        [$second] = $this->simulate(seed: 123, games: 5, updates: 20, delayMs: 0);

        self::assertSame($first, $second);
    }

    /**
     * @return array{string, Scoreboard, FakeSleeper}
     */
    private function simulate(int $seed, int $games, int $updates, int $delayMs): array
    {
        $catalog = WorldCupTeams::catalog();
        $board = new Scoreboard($catalog, new InMemoryGameRepository());
        $sleeper = new FakeSleeper();
        $out = fopen('php://memory', 'w+');
        self::assertIsResource($out);

        (new Simulation($board, $catalog, new Randomizer(new Mt19937($seed)), $sleeper, new GameFormatter(), $out))
            ->run($games, $updates, $delayMs);

        rewind($out);
        $output = stream_get_contents($out);
        self::assertIsString($output);

        return [$output, $board, $sleeper];
    }
}
