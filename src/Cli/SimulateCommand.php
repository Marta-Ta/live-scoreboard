<?php

declare(strict_types=1);

namespace LiveScoreboard\Cli;

use LiveScoreboard\Infrastructure\InMemoryGameRepository;
use LiveScoreboard\Infrastructure\WorldCupTeams;
use LiveScoreboard\Scoreboard;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Entry point of bin/scoreboard: parses arguments and wires the simulation.
 *
 * Deliberately also the composition root of the demo: the seed is known only after
 * parsing, and the Randomizer needs it, so wiring here avoids a factory indirection.
 * A real application would wire Scoreboard in its DI container instead.
 */
final class SimulateCommand
{
    public const int EXIT_OK = 0;
    public const int EXIT_INVALID_ARGUMENTS = 2;

    /**
     * @param resource $stdout
     * @param resource $stderr
     */
    public function __construct(
        private readonly Sleeper $sleeper,
        private $stdout,
        private $stderr,
    ) {}

    /**
     * @param list<string> $args argv without the script name
     */
    public function run(array $args): int
    {
        try {
            $arguments = SimulationArguments::fromArgv($args);
        } catch (InvalidArguments $e) {
            fwrite($this->stderr, $e->getMessage() . "\n" . SimulationArguments::USAGE . "\n");

            return self::EXIT_INVALID_ARGUMENTS;
        }

        $seed = $arguments->seed ?? random_int(PHP_INT_MIN, PHP_INT_MAX);
        fwrite($this->stdout, "Seed: {$seed}\n");

        $catalog = WorldCupTeams::catalog();
        $simulation = new Simulation(
            new Scoreboard($catalog, new InMemoryGameRepository()),
            $catalog,
            new Randomizer(new Mt19937($seed)),
            $this->sleeper,
            new GameFormatter(),
            $this->stdout,
        );
        $simulation->run($arguments->games, $arguments->updates, $arguments->delayMs);

        return self::EXIT_OK;
    }
}
