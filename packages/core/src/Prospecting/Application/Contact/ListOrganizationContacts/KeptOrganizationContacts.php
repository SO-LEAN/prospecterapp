<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ListOrganizationContacts;

final class KeptOrganizationContacts implements ListOrganizationContactsOutput
{
    public private(set) ?OrganizationContacts $contacts = null;

    public function present(OrganizationContacts $contacts): void
    {
        $this->contacts = $contacts;
    }
}
