<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ConsultTagsOfContacts;

use Prospecter\Core\Campaigns\Application\Tagging\ConsultContactTags\ContactTagsResponse;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ConsultTagsOfContactsOutput extends OutputPort
{
    /**
     * @param list<ContactTagsResponse> $contacts those of the account, in the order requested
     */
    public function present(array $contacts): void;
}
