<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ViewOrganizationsOfContacts;

final class KeptOrganizationsOfContacts implements ViewOrganizationsOfContactsOutput
{
    /**
     * @var array<string, list<OrganizationOfContact>>
     */
    public private(set) array $organizations;

    /**
     * @param array<string, list<OrganizationOfContact>> $organizations by person id, with every person asked about
     */
    public function present(array $organizations): void
    {
        $this->organizations = $organizations;
    }
}
