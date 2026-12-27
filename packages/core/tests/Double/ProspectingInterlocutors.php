<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Contract\Service\WhichOrganizationsNameTheseContacts\KeptOrganizationsNamingContacts;
use Prospecter\Core\Prospecting\Contract\Service\WhichOrganizationsNameTheseContacts\OrganizationsNamingContactResponse;
use Prospecter\Core\Prospecting\Contract\Service\WhichOrganizationsNameTheseContacts\WhichOrganizationsNameTheseContacts;
use Prospecter\Core\Prospecting\Contract\Service\WhichOrganizationsNameTheseContacts\WhichOrganizationsNameTheseContactsService;
use Prospecter\Core\Sales\Domain\Model\ContactId;
use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\Sales\Domain\Port\Interlocutors;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The API's anticorruption layer in the scenarios (ADR 0045, 0089, 0263): Prospecting's
 * `WhichOrganizationsNameTheseContactsService`, asked about a set of one.
 */
final readonly class ProspectingInterlocutors implements Interlocutors
{
    public function __construct(private WhichOrganizationsNameTheseContactsService $whichOrganizationsNameTheseContactsService)
    {
    }

    public function isAContactOf(AccountId $accountId, ContactId $contact, OrganizationId $organization): bool
    {
        $kept = new KeptOrganizationsNamingContacts();
        ($this->whichOrganizationsNameTheseContactsService)(new WhichOrganizationsNameTheseContacts($accountId->value, [$contact->value]), $kept);

        return array_any($kept->contacts, static fn (OrganizationsNamingContactResponse $named): bool => $named->personId === $contact->value && in_array($organization->value, $named->organizationIds, true));
    }
}
