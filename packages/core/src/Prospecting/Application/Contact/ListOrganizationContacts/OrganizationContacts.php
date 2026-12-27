<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ListOrganizationContacts;

use Prospecter\Core\Prospecting\Application\OrganizationSheet;

final readonly class OrganizationContacts
{
    /**
     * @param list<string> $contactIds in the order they were attached
     */
    public function __construct(
        public OrganizationSheet $organization,
        public array $contactIds,
    ) {
    }
}
