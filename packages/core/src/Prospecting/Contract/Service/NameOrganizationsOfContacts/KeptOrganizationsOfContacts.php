<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\NameOrganizationsOfContacts;

final class KeptOrganizationsOfContacts implements NameOrganizationsOfContactsOutput
{
    /**
     * @var list<OrganizationsOfContactResponse>
     */
    public private(set) array $contacts = [];

    public function present(array $contacts): void
    {
        $this->contacts = $contacts;
    }
}
