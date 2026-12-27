<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichOrganizationsNameTheseContacts;

interface WhichOrganizationsNameTheseContactsOutput
{
    /**
     * @param list<OrganizationsNamingContactResponse> $contacts in the order asked
     */
    public function present(array $contacts): void;
}
