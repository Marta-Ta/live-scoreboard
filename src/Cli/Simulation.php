<?php

declare(strict_types=1);

namespace LiveScoreboard\Cli;

use LiveScoreboard\Domain\TeamCatalog;
use LiveScoreboard\GameView;
use LiveScoreboard\Scoreboard;
use Random\Randomizer;

/**
 * Demo: draws teams, starts games and scores random goals through the public Scoreboard API.
 */
final class Simulation
{
    /**
     * @param resource $out
     */
    public function __construct(
        private readonly Scoreboard $board,
        private readonly TeamCatalog $catalog,
        private readonly Randomizer $random,
        private readonly Sleeper $sleeper,
        private readonly GameFormatter $formatter,
        private $out,
    ) {}

    public function run(int $games, int $updates, int $delayMs): void
    {
        $teams = array_slice($this->random->shuffleArray($this->catalog->all()), 0, 2 * $games);
        foreach (array_chunk($teams, 2) as [$home, $away]) {
            $this->board->startGame($home->code->value, $away->code->value);
        }

        for ($i = 1; $i <= $updates; $i++) {
            $live = $this->board->liveGames();
            $scored = $this->withGoal($live[$this->random->getInt(0, count($live) - 1)], $this->random->getInt(0, 1) === 0);

            $this->board->updateScore($scored->homeCode, $scored->awayCode, $scored->homeScore, $scored->awayScore);
            $this->write(sprintf("[%2d/%d] %s\n", $i, $updates, $this->formatter->short($scored)));
            $this->sleeper->sleep($delayMs);
        }

        $this->writeList('Live games (start order)', $this->board->liveGames());
        $this->writeList('Summary', $this->board->summary());
    }

    private function withGoal(GameView $game, bool $home): GameView
    {
        return new GameView(
            $game->homeCode,
            $game->homeName,
            $game->homeScore + ($home ? 1 : 0),
            $game->awayCode,
            $game->awayName,
            $game->awayScore + ($home ? 0 : 1),
        );
    }

    /**
     * @param list<GameView> $games
     */
    private function writeList(string $title, array $games): void
    {
        $this->write("\n{$title}\n");
        foreach ($games as $i => $game) {
            $this->write(sprintf("%d. %s\n", $i + 1, $this->formatter->full($game)));
        }
    }

    private function write(string $text): void
    {
        fwrite($this->out, $text);
    }
}
