<?php

declare(strict_types=1);

namespace LiveScoreboard\Tests\Cli;

use LiveScoreboard\Cli\GameFormatter;
use LiveScoreboard\GameView;
use PHPUnit\Framework\TestCase;

final class GameFormatterTest extends TestCase
{
    public function testFullUsesNames(): void
    {
        self::assertSame('Uruguay 6 - Italy 6', (new GameFormatter())->full(self::view()));
    }

    public function testShortUsesCodesAroundScore(): void
    {
        self::assertSame('URU 6 - 6 ITA', (new GameFormatter())->short(self::view()));
    }

    private static function view(): GameView
    {
        return new GameView('URU', 'Uruguay', 6, 'ITA', 'Italy', 6);
    }
}
