<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ConsultOrganizationTags;

/** The tags an organization carries, written with their `#` (ADR 0142). */
final readonly class OrganizationTagsResponse
{
    /**
     * @param list<string> $tags      put by hand, sorted by name
     * @param list<string> $automatic set by Prospecter from where it is: the big city, then its department and its region
     */
    public function __construct(
        public string $organizationId,
        public array $tags,
        public array $automatic,
    ) {
    }
}
