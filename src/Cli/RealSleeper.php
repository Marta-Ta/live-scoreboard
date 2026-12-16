<?php

declare(strict_types=1);

namespace LiveScoreboard\Cli;

final class RealSleeper implements Sleeper
{
    public function sleep(int $milliseconds): void
    {
        if ($milliseconds > 0) {
            usleep($milliseconds * 1000);
        }
    }
}
