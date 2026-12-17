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

    public function testAcceptsUpperLimit(): void
    {
        self::assertSame(600, (new Score(Score::MAX, Score::MAX))->total());
        self::assertSame(300, Score::MAX);
    }

    #[TestWith([301, 0])]
    #[TestWith([0, 301])]
    #[TestWith([PHP_INT_MAX, 1])]
    public function testRejectsAboveUpperLimit(int $home, int $away): void
    {
        $this->expectException(InvalidScore::class);

        new Score($home, $away);
    }

    #[TestWith([-1, 0])]
    #[TestWith([0, -1])]
    public function testRejectsNegative(int $home, int $away): void
    {
        $this->expectException(InvalidScore::class);

        new Score($home, $away);
    }
}
