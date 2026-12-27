<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Port;

use Prospecter\Core\PersonalData\Domain\Model\OrganizationId;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface OrganizationsOfContacts
{
    /**
     * @param list<PersonId> $contacts
     *
     * @return array<string, list<OrganizationId>> by person id; a contact no organization names is absent
     */
    public function organizationsOf(array $contacts, AccountId $accountId): array;
}
