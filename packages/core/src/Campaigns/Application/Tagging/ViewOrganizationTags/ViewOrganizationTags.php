<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ViewOrganizationTags;

final readonly class ViewOrganizationTags
{
    /**
     * @param list<string> $organizationIds a set
     */
    public function __construct(
        public string $memberId,
        public array $organizationIds,
    ) {
    }
}
