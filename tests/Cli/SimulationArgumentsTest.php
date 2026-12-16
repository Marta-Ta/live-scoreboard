<?php

declare(strict_types=1);

namespace LiveScoreboard\Tests\Cli;

use LiveScoreboard\Cli\InvalidArguments;
use LiveScoreboard\Cli\SimulationArguments;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SimulationArgumentsTest extends TestCase
{
    public function testParsesPositionalArgumentsWithDefaults(): void
    {
        self::assertEquals(new SimulationArguments(3, 10, null, 1000), SimulationArguments::fromArgv(['3', '10']));
    }

    public function testParsesOptions(): void
    {
        self::assertEquals(
            new SimulationArguments(3, 10, 42, 0),
            SimulationArguments::fromArgv(['3', '10', '--seed=42', '--delay=0']),
        );
    }

    public function testOptionsMayComeFirst(): void
    {
        self::assertEquals(
            new SimulationArguments(3, 10, -7, 250),
            SimulationArguments::fromArgv(['--delay=250', '--seed=-7', '3', '10']),
        );
    }

    public function testAcceptsBoundaries(): void
    {
        self::assertEquals(new SimulationArguments(1, 1, null, 1000), SimulationArguments::fromArgv(['1', '1']));
        self::assertEquals(new SimulationArguments(9, 29, null, 1000), SimulationArguments::fromArgv(['9', '29']));
        self::assertEquals(new SimulationArguments(1, 1, null, 10000), SimulationArguments::fromArgv(['1', '1', '--delay=10000']));
    }

    /**
     * @param list<string> $args
     */
    #[DataProvider('invalidArgvProvider')]
    public function testRejectsInvalidInput(array $args): void
    {
        $this->expectException(InvalidArguments::class);

        SimulationArguments::fromArgv($args);
    }

    /**
     * @return iterable<string, array{list<string>}>
     */
    public static function invalidArgvProvider(): iterable
    {
        yield 'no arguments' => [[]];
        yield 'missing updates' => [['3']];
        yield 'extra positional' => [['3', '10', '7']];
        yield 'games not a number' => [['abc', '10']];
        yield 'games fractional' => [['3.5', '10']];
        yield 'games negative' => [['-3', '10']];
        yield 'games zero' => [['0', '10']];
        yield 'games too many' => [['10', '10']];
        yield 'updates zero' => [['3', '0']];
        yield 'updates too many' => [['3', '30']];
        yield 'negative delay' => [['3', '10', '--delay=-1']];
        yield 'empty delay' => [['3', '10', '--delay=']];
        yield 'delay above limit' => [['3', '10', '--delay=10001']];
        yield 'delay overflowing' => [['3', '10', '--delay=9223372036854775807']];
        yield 'seed not a number' => [['3', '10', '--seed=x']];
        yield 'unknown option' => [['3', '10', '--verbose']];
        yield 'huge number' => [['99999999999999999999', '10']];
    }
}
