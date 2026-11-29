<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ConsultOrganizationTags;

final readonly class ConsultOrganizationTags
{
    /**
     * @param list<string> $organizationIds a set: an organization's sheet asks for one, and the organizations' list asks
     *                                      for its page
     */
    public function __construct(
        public string $memberId,
        public array $organizationIds,
    ) {
    }
}
