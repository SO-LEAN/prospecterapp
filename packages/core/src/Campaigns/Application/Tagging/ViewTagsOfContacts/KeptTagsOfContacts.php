<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ViewTagsOfContacts;

use Prospecter\Core\Campaigns\Application\Port\ContactTagSources;

final class KeptTagsOfContacts implements ViewTagsOfContactsOutput
{
    /** @var list<ContactTagSources> */
    public private(set) array $contacts = [];

    public function present(array $contacts): void
    {
        $this->contacts = $contacts;
    }
}
