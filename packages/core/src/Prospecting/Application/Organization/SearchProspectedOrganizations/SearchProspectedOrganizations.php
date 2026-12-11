<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations;

use Prospecter\Core\Prospecting\Domain\Model\OrganizationOrder;

/**
 * `asOf` is the moment of reading: an exchange planned before it is no longer to come. Without next step keeps the
 * organizations with neither an exchange to come nor an open to-do.
 */
final readonly class SearchProspectedOrganizations
{
    public function __construct(
        public string $prospectorId,
        public \DateTimeImmutable $asOf,
        public string $query = '',
        public ?string $after = null,
        public int $max = 20,
        public string $order = OrganizationOrder::Newest->value,
        public bool $withoutNextStep = false,
    ) {
    }
}
