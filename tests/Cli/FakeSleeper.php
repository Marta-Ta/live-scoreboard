<?php

declare(strict_types=1);

namespace LiveScoreboard\Tests\Cli;

use LiveScoreboard\Cli\Sleeper;

final class FakeSleeper implements Sleeper
{
    /** @var list<int> */
    public array $calls = [];

    public function sleep(int $milliseconds): void
    {
        $this->calls[] = $milliseconds;
    }
}
