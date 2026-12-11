<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations;

/**
 * `asOf` is the moment of reading: an exchange planned before it is no longer to come.
 */
final readonly class SearchProspectedOrganizations
{
    public function __construct(
        public string $prospectorId,
        public \DateTimeImmutable $asOf,
        public string $query = '',
        public ?string $after = null,
        public int $max = 20,
    ) {
    }
}
