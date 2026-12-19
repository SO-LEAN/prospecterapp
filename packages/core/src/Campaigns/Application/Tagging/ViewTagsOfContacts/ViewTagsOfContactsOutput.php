<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ViewTagsOfContacts;

use Prospecter\Core\Campaigns\Application\Tagging\ContactTagsResponse;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewTagsOfContactsOutput extends OutputPort
{
    /**
     * @param list<ContactTagsResponse> $contacts those of the account, in the order requested
     */
    public function present(array $contacts): void;
}
