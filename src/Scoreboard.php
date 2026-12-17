<?php

declare(strict_types=1);

namespace LiveScoreboard;

use LiveScoreboard\Domain\ByTotalScoreThenMostRecent;
use LiveScoreboard\Domain\Exception\GameNotFound;
use LiveScoreboard\Domain\Exception\TeamAlreadyPlaying;
use LiveScoreboard\Domain\Game;
use LiveScoreboard\Domain\GameOrder;
use LiveScoreboard\Domain\GameRepository;
use LiveScoreboard\Domain\Score;
use LiveScoreboard\Domain\TeamCatalog;
use LiveScoreboard\Domain\TeamCode;

/**
 * Public API of the live score board.
 *
 * Owns the rules that span several games (a team plays one live game at a time,
 * games are addressed by the ordered home/away pair). Single-game rules live in
 * the domain objects. All errors implement Domain\Exception\ScoreboardException;
 * a rejected operation leaves the board unchanged.
 */
final class Scoreboard
{
    public function __construct(
        private readonly TeamCatalog $catalog,
        private readonly GameRepository $games,
        private readonly GameOrder $order = new ByTotalScoreThenMostRecent(),
    ) {}

    public function startGame(string $homeCode, string $awayCode): void
    {
        $home = $this->catalog->get(TeamCode::fromString($homeCode))->code;
        $away = $this->catalog->get(TeamCode::fromString($awayCode))->code;

        $game = new Game($home, $away, $this->games->nextSequence());

        foreach ([$home, $away] as $team) {
            if ($this->games->isTeamPlaying($team)) {
                throw TeamAlreadyPlaying::team($team);
            }
        }

        $this->games->add($game);
    }

    public function updateScore(string $homeCode, string $awayCode, int $homeScore, int $awayScore): void
    {
        $game = $this->liveGame($homeCode, $awayCode);
        $score = new Score($homeScore, $awayScore);

        $game->updateScore($score);
        $this->games->save($game);
    }

    public function finishGame(string $homeCode, string $awayCode): void
    {
        $this->games->remove($this->liveGame($homeCode, $awayCode));
    }

    /**
     * @return list<GameView> in start order
     */
    public function liveGames(): array
    {
        return array_map($this->view(...), $this->games->all());
    }

    /**
     * @return list<GameView> by total score descending, most recently started first on ties
     */
    public function summary(): array
    {
        return array_map($this->view(...), $this->order->sort($this->games->all()));
    }

    private function liveGame(string $homeCode, string $awayCode): Game
    {
        $home = $this->catalog->get(TeamCode::fromString($homeCode))->code;
        $away = $this->catalog->get(TeamCode::fromString($awayCode))->code;

        return $this->games->find($home, $away) ?? throw GameNotFound::between($home, $away);
    }

    private function view(Game $game): GameView
    {
        return new GameView(
            $game->home->value,
            $this->catalog->get($game->home)->name,
            $game->score->home,
            $game->away->value,
            $this->catalog->get($game->away)->name,
            $game->score->away,
        );
    }
}
