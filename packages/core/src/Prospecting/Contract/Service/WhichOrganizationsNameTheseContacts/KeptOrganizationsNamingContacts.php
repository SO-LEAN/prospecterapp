<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichOrganizationsNameTheseContacts;

final class KeptOrganizationsNamingContacts implements WhichOrganizationsNameTheseContactsOutput
{
    /**
     * @var list<OrganizationsNamingContactResponse>
     */
    public private(set) array $contacts = [];

    public function present(array $contacts): void
    {
        $this->contacts = $contacts;
    }
}
