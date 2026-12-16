<?php

declare(strict_types=1);

namespace LiveScoreboard\Cli;

use LiveScoreboard\GameView;

final class GameFormatter
{
    /** "Uruguay 6 - Italy 6", as in the task's summary. */
    public function full(GameView $game): string
    {
        return sprintf('%s %d - %s %d', $game->homeName, $game->homeScore, $game->awayName, $game->awayScore);
    }

    /** "URU 6 - 6 ITA", compact form for the goal log. */
    public function short(GameView $game): string
    {
        return sprintf('%s %d - %d %s', $game->homeCode, $game->homeScore, $game->awayScore, $game->awayCode);
    }
}
