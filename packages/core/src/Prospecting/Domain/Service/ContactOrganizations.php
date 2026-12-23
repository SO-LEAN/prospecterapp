<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Service;

use Prospecter\Core\Prospecting\Domain\Exception\ContactToAttachOfAnother;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownContact;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ContactToAttach;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Model\TimelineIntent;
use Prospecter\Core\Prospecting\Domain\Repository\ContactToAttachRepository;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\Prospecting\Domain\Rule\TimelinePossibilities;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/** The rule covers the account's whole prospecting base, which no single organization reaches (ADR 0039). */
final readonly class ContactOrganizations
{
    public function __construct(private OrganizationRepository $organizations, private ContactToAttachRepository $contactsToAttach)
    {
    }

    /**
     * @return non-empty-list<OrganizationId>
     *
     * @throws UnknownContact
     */
    public function of(ContactId $contact, AccountId $account): array
    {
        $ids = $this->idsNaming($contact, $account);

        return [] === $ids ? throw UnknownContact::identifiedBy($contact) : $ids;
    }

    /**
     * @return list<OrganizationId>
     *
     * @throws UnknownContact|ContactToAttachOfAnother
     */
    public function keepersOf(ContactId $contact, Prospector $prospector): array
    {
        $ids = $this->idsNaming($contact, $prospector->accountId);

        if ([] === $ids) {
            $this->ensureHeldBy($this->toAttach($contact, $prospector->accountId) ?? throw UnknownContact::identifiedBy($contact), $prospector);
        }

        return $ids;
    }

    /**
     * @return list<TimelineIntent>
     */
    public function timelineIntentsOf(ContactId $contact, Prospector $prospector): array
    {
        if (!$this->isAContactOfTheAccount($contact, $prospector->accountId)) {
            return [];
        }

        return TimelinePossibilities::given($this->isToAttachByAnother($contact, $prospector));
    }

    private function isToAttachByAnother(ContactId $contact, Prospector $prospector): bool
    {
        $contactToAttach = $this->toAttach($contact, $prospector->accountId);

        return null !== $contactToAttach && !$contactToAttach->isHeldBy($prospector->id);
    }

    /**
     * @throws ContactToAttachOfAnother
     */
    private function ensureHeldBy(ContactToAttach $contactToAttach, Prospector $prospector): void
    {
        if (!$contactToAttach->isHeldBy($prospector->id)) {
            throw ContactToAttachOfAnother::untilAttached();
        }
    }

    public function isAContactOfTheAccount(ContactId $person, AccountId $account): bool
    {
        return [] !== $this->naming($person, $account) || null !== $this->toAttach($person, $account);
    }

    /**
     * @return list<OrganizationId>
     */
    private function idsNaming(ContactId $contact, AccountId $account): array
    {
        return array_map(static fn (Organization $organization): OrganizationId => $organization->id(), $this->naming($contact, $account));
    }

    /**
     * @return list<Organization>
     */
    private function naming(ContactId $contact, AccountId $account): array
    {
        return $this->organizations->withContacts([$contact], $account);
    }

    private function toAttach(ContactId $person, AccountId $account): ?ContactToAttach
    {
        $contactToAttach = $this->contactsToAttach->find($person);

        return $contactToAttach?->accountId()->equals($account) ? $contactToAttach : null;
    }
}
