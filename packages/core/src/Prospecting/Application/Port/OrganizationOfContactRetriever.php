<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Contact\ViewOrganizationsOfContacts\OrganizationOfContact;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface OrganizationOfContactRetriever
{
    /**
     * @param list<ContactId> $contacts
     *
     * @return array<string, list<OrganizationOfContact>> by person id
     */
    public function ofContacts(array $contacts, AccountId $accountId): array;

    /**
     * @param list<ContactId> $contacts
     *
     * @return array<string, non-empty-list<OrganizationOfContact>> by person id
     */
    public function ofNamedContacts(array $contacts, AccountId $accountId): array;
}
