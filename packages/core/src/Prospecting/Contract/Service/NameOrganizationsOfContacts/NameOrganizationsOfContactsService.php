<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\NameOrganizationsOfContacts;

interface NameOrganizationsOfContactsService
{
    public function __invoke(NameOrganizationsOfContacts $query, NameOrganizationsOfContactsOutput $output): void;
}
