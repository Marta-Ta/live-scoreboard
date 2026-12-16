<?php

declare(strict_types=1);

namespace LiveScoreboard\Domain;

/**
 * A catalog entry: stable code plus the name shown to people.
 */
final readonly class Team
{
    public function __construct(
        public TeamCode $code,
        public string $name,
    ) {
        if (trim($name) === '') {
            // Catalog data error (programming mistake), not a domain rule violation.
            throw new \InvalidArgumentException(sprintf('Team %s must have a name.', $code->value));
        }
    }
}
