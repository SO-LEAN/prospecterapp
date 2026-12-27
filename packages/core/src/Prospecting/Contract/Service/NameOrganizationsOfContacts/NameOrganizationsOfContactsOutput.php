<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\NameOrganizationsOfContacts;

interface NameOrganizationsOfContactsOutput
{
    /**
     * @param list<OrganizationsOfContactResponse> $contacts in the order asked
     */
    public function present(array $contacts): void;
}
