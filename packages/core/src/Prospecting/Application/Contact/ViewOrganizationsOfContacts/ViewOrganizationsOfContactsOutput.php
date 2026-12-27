<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ViewOrganizationsOfContacts;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewOrganizationsOfContactsOutput extends OutputPort
{
    /**
     * @param array<string, list<OrganizationOfContact>> $organizations by person id, with every person asked about
     */
    public function present(array $organizations): void;
}
