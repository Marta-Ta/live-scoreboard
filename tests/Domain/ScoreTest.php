<?php

declare(strict_types=1);

namespace LiveScoreboard\Tests\Domain;

use LiveScoreboard\Domain\Exception\InvalidScore;
use LiveScoreboard\Domain\Score;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class ScoreTest extends TestCase
{
    public function testZeroIsNilNil(): void
    {
        $score = Score::zero();

        self::assertSame(0, $score->home);
        self::assertSame(0, $score->away);
    }

    public function testTotal(): void
    {
        self::assertSame(12, (new Score(10, 2))->total());
    }

    #[TestWith([-1, 0])]
    #[TestWith([0, -1])]
    public function testRejectsNegative(int $home, int $away): void
    {
        $this->expectException(InvalidScore::class);

        new Score($home, $away);
    }
}
