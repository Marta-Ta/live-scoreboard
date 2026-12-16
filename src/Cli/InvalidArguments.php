<?php

declare(strict_types=1);

namespace LiveScoreboard\Cli;

/**
 * Bad command-line input. A CLI concern, deliberately not a ScoreboardException.
 */
final class InvalidArguments extends \InvalidArgumentException {}
