<?php

declare(strict_types=1);

namespace LiveScoreboard\Tests\Cli;

use LiveScoreboard\Cli\SimulateCommand;
use PHPUnit\Framework\TestCase;

final class SimulateCommandTest extends TestCase
{
    public function testInvalidArgumentsPrintUsageAndReturnTwo(): void
    {
        [$exitCode, $stdout, $stderr] = $this->runCommand(['0', '5']);

        self::assertSame(2, $exitCode);
        self::assertSame('', $stdout);
        self::assertStringContainsString('Usage:', $stderr);
    }

    public function testValidRunPrintsSeedAndSummary(): void
    {
        [$exitCode, $stdout, $stderr] = $this->runCommand(['2', '5', '--seed=1', '--delay=0']);

        self::assertSame(0, $exitCode);
        self::assertStringStartsWith("Seed: 1\n", $stdout);
        self::assertStringContainsString("\nSummary\n", $stdout);
        self::assertSame('', $stderr);
    }

    public function testRandomSeedIsPrintedWhenNotGiven(): void
    {
        [$exitCode, $stdout] = $this->runCommand(['1', '1', '--delay=0']);

        self::assertSame(0, $exitCode);
        self::assertMatchesRegularExpression('/^Seed: -?\d+\n/', $stdout);
    }

    /**
     * @param list<string> $args
     *
     * @return array{int, string, string}
     */
    private function runCommand(array $args): array
    {
        $stdout = fopen('php://memory', 'w+');
        $stderr = fopen('php://memory', 'w+');
        self::assertIsResource($stdout);
        self::assertIsResource($stderr);

        $exitCode = (new SimulateCommand(new FakeSleeper(), $stdout, $stderr))->run($args);

        rewind($stdout);
        rewind($stderr);

        return [$exitCode, (string) stream_get_contents($stdout), (string) stream_get_contents($stderr)];
    }
}
