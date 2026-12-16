<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ConsultProspectingStatusesOfContacts;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ConsultProspectingStatusesOfContactsOutput extends OutputPort
{
    /**
     * @param array<string, string> $statuses a value of `ProspectingStatus` by person id, with every person asked about
     */
    public function present(array $statuses): void;
}
