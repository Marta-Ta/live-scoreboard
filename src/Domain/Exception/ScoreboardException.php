<?php

declare(strict_types=1);

namespace LiveScoreboard\Domain\Exception;

/**
 * Marker for every error raised by the score board domain,
 * so callers can catch all of them in one place.
 */
interface ScoreboardException extends \Throwable {}
