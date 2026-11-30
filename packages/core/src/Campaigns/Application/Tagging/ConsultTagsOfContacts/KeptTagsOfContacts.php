<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ConsultTagsOfContacts;

use Prospecter\Core\Campaigns\Application\Tagging\ConsultContactTags\ContactTagsResponse;

final class KeptTagsOfContacts implements ConsultTagsOfContactsOutput
{
    /** @var list<ContactTagsResponse> */
    public private(set) array $contacts = [];

    public function present(array $contacts): void
    {
        $this->contacts = $contacts;
    }
}
