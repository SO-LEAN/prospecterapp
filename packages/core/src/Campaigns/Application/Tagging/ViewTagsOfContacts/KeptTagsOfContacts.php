<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ViewTagsOfContacts;

use Prospecter\Core\Campaigns\Application\Tagging\ContactTagsResponse;

final class KeptTagsOfContacts implements ViewTagsOfContactsOutput
{
    /** @var list<ContactTagsResponse> */
    public private(set) array $contacts = [];

    public function present(array $contacts): void
    {
        $this->contacts = $contacts;
    }
}
