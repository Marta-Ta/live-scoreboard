<?php

declare(strict_types=1);

namespace LiveScoreboard\Domain;

use LiveScoreboard\Domain\Exception\InvalidTeamCode;

/**
 * Stable identity of a team (FIFA-style 3-letter code, e.g. "MEX").
 * Display names live in the TeamCatalog, never here.
 */
final readonly class TeamCode
{
    private function __construct(
        public string $value,
    ) {}

    public static function fromString(string $code): self
    {
        $normalized = strtoupper(trim($code));

        if (preg_match('/^[A-Z]{3}$/', $normalized) !== 1) {
            throw InvalidTeamCode::fromInput($code);
        }

        return new self($normalized);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
