<?php

declare(strict_types=1);

namespace LiveScoreboard\Cli;

final readonly class SimulationArguments
{
    public const string USAGE = 'Usage: bin/scoreboard <games 1-9> <updates 1-29> [--seed=<int>] [--delay=<ms 0-10000>]';

    private const int MAX_GAMES = 9;
    private const int MAX_UPDATES = 29;
    private const int DEFAULT_DELAY_MS = 1000;
    private const int MAX_DELAY_MS = 10000;

    public function __construct(
        public int $games,
        public int $updates,
        public ?int $seed,
        public int $delayMs,
    ) {}

    /**
     * @param list<string> $args argv without the script name
     *
     * @throws InvalidArguments
     */
    public static function fromArgv(array $args): self
    {
        $positional = [];
        $seed = null;
        $delayMs = self::DEFAULT_DELAY_MS;

        foreach ($args as $arg) {
            if (str_starts_with($arg, '--seed=')) {
                $seed = self::integer(substr($arg, 7), '--seed');
            } elseif (str_starts_with($arg, '--delay=')) {
                $delayMs = self::integer(substr($arg, 8), '--delay');
                if ($delayMs < 0 || $delayMs > self::MAX_DELAY_MS) {
                    throw new InvalidArguments(sprintf('--delay must be between 0 and %d milliseconds.', self::MAX_DELAY_MS));
                }
            } elseif (str_starts_with($arg, '-') && preg_match('/^-\d/', $arg) !== 1) {
                throw new InvalidArguments(sprintf('Unknown option "%s".', $arg));
            } else {
                $positional[] = $arg;
            }
        }

        if (count($positional) !== 2) {
            throw new InvalidArguments('Expected exactly two arguments: number of games and number of score updates.');
        }

        $games = self::integer($positional[0], 'games');
        $updates = self::integer($positional[1], 'updates');

        if ($games < 1 || $games > self::MAX_GAMES) {
            throw new InvalidArguments(sprintf('games must be between 1 and %d.', self::MAX_GAMES));
        }
        if ($updates < 1 || $updates > self::MAX_UPDATES) {
            throw new InvalidArguments(sprintf('updates must be between 1 and %d.', self::MAX_UPDATES));
        }

        return new self($games, $updates, $seed, $delayMs);
    }

    private static function integer(string $value, string $name): int
    {
        $int = preg_match('/^-?\d+$/', $value) === 1
            ? filter_var($value, FILTER_VALIDATE_INT)
            : false;

        if ($int === false) {
            throw new InvalidArguments(sprintf('%s must be an integer, got "%s".', $name, $value));
        }

        return $int;
    }
}
