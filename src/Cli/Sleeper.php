<?php

declare(strict_types=1);

namespace LiveScoreboard\Cli;

interface Sleeper
{
    public function sleep(int $milliseconds): void;
}
