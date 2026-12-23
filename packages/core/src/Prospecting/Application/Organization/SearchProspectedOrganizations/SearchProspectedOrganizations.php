<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations;

use Prospecter\Core\Prospecting\Domain\Model\OrganizationOrder;

final readonly class SearchProspectedOrganizations
{
    /**
     * @param \DateTimeImmutable $asOf            on the reader's clock
     * @param list<string>       $statuses        `ProspectingStatus` values, all of them when empty
     * @param list<string>       $temperatures    `Temperature` values, all of them when empty
     * @param list<string>       $personIds       the persons PersonalData finds by the text
     * @param list<string>|null  $organizationIds the only organizations to keep and count, whatever the text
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
        public array $personIds = [],
        public ?array $organizationIds = null,
    ) {
    }
}
