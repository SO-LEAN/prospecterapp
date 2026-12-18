<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations;

use Prospecter\Core\Prospecting\Domain\Model\OrganizationOrder;

/**
 * `asOf` is the moment of reading: an exchange planned before it is no longer to come. Without next step keeps the
 * organizations with neither an exchange to come nor an open to-do. `statuses` keeps those with one of these
 * prospecting statuses, values of `ProspectingStatus`, and keeps them all when empty. `temperatures` keeps those with
 * one of these temperatures on the reader's clock, values of `Temperature`, and keeps them all when empty. `tags` keeps
 * those that carry every chosen tag, and counts them. A search is by text or by tags, never both: chosen tags leave the
 * text aside.
 */
final readonly class SearchProspectedOrganizations
{
    /**
     * @param list<string> $statuses
     * @param list<string> $temperatures
     * @param list<string> $tags
     */
    public function __construct(
        public string $prospectorId,
        public \DateTimeImmutable $asOf,
        public string $query = '',
        public ?string $after = null,
        public int $max = 20,
        public string $order = OrganizationOrder::Newest->value,
        public bool $withoutNextStep = false,
        public array $statuses = [],
        public array $temperatures = [],
        public array $tags = [],
    ) {
    }
}
