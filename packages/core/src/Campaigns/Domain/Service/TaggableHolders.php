<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Service;

use Prospecter\Core\Campaigns\Domain\Exception\UnknownContact;
use Prospecter\Core\Campaigns\Domain\Exception\UnknownOrganization;
use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\Campaigns\Domain\Model\Holder;
use Prospecter\Core\Campaigns\Domain\Model\HolderKind;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationId;
use Prospecter\Core\Campaigns\Domain\Port\TaggableContacts;
use Prospecter\Core\Campaigns\Domain\Port\TaggableOrganizations;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class TaggableHolders
{
    public function __construct(
        private TaggableOrganizations $organizations,
        private TaggableContacts $contacts,
    ) {
    }

    /**
     * @throws UnknownOrganization
     * @throws UnknownContact
     */
    public function ensureKnownBy(AccountId $accountId, Holder $holder): void
    {
        match ($holder->kind) {
            HolderKind::Organization => $this->ensureProspectedBy($accountId, [new OrganizationId($holder->id->value)]),
            HolderKind::Contact => $this->ensureContactsOf($accountId, [new ContactId($holder->id->value)]),
        };
    }

    /**
     * @param list<OrganizationId> $organizations
     *
     * @return list<OrganizationId> in the given order
     */
    public function prospectedAmong(AccountId $accountId, array $organizations): array
    {
        return $this->organizations->prospectedAmong($organizations, $accountId);
    }

    /**
     * @param list<OrganizationId> $organizations
     *
     * @throws UnknownOrganization
     */
    public function ensureProspectedBy(AccountId $accountId, array $organizations): void
    {
        $prospected = $this->organizations->prospectedAmong($organizations, $accountId);
        $unknown = array_find($organizations, static fn (OrganizationId $organization): bool => !array_any($prospected, $organization->equals(...)));

        if (null !== $unknown) {
            throw UnknownOrganization::identifiedBy($unknown);
        }
    }

    /**
     * @param list<ContactId> $persons
     *
     * @throws UnknownContact
     */
    public function ensureContactsOf(AccountId $accountId, array $persons): void
    {
        $contacts = $this->contacts->contactsAmong($persons, $accountId);
        $unknown = array_find($persons, static fn (ContactId $person): bool => !array_any($contacts, $person->equals(...)));

        if (null !== $unknown) {
            throw UnknownContact::identifiedBy($unknown);
        }
    }
}
