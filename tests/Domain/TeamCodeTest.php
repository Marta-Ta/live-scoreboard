<?php

declare(strict_types=1);

namespace LiveScoreboard\Tests\Domain;

use LiveScoreboard\Domain\Exception\InvalidTeamCode;
use LiveScoreboard\Domain\TeamCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TeamCodeTest extends TestCase
{
    public function testKeepsValidCode(): void
    {
        self::assertSame('MEX', TeamCode::fromString('MEX')->value);
    }

    public function testNormalizesWhitespaceAndCase(): void
    {
        self::assertSame('MEX', TeamCode::fromString(' mex ')->value);
    }

    #[DataProvider('invalidCodes')]
    public function testRejectsInvalidCode(string $code): void
    {
        $this->expectException(InvalidTeamCode::class);

        TeamCode::fromString($code);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidCodes(): iterable
    {
        yield 'empty' => [''];
        yield 'too short' => ['ME'];
        yield 'too long' => ['MEXI'];
        yield 'digit' => ['M3X'];
        yield 'non-ascii letter' => ['MÉX'];
        yield 'inner space' => ['M X'];
    }

    public function testEquality(): void
    {
        self::assertTrue(TeamCode::fromString('mex')->equals(TeamCode::fromString('MEX')));
        self::assertFalse(TeamCode::fromString('MEX')->equals(TeamCode::fromString('CAN')));
    }
}
