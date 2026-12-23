<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichOrganizationsNameTheseContacts;

interface WhichOrganizationsNameTheseContactsService
{
    public function __invoke(WhichOrganizationsNameTheseContacts $query, WhichOrganizationsNameTheseContactsOutput $output): void;
}
