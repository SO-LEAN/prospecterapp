<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ListOrganizationContacts;

final readonly class ListOrganizationContacts
{
    public function __construct(
        public string $organizationId,
    ) {
    }
}
