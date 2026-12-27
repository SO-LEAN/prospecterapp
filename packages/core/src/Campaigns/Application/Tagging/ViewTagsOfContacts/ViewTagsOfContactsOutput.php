<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ViewTagsOfContacts;

use Prospecter\Core\Campaigns\Application\Port\ContactTagSources;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewTagsOfContactsOutput extends OutputPort
{
    /**
     * @param list<ContactTagSources> $contacts one per contact requested, in the order requested
     */
    public function present(array $contacts): void;
}
