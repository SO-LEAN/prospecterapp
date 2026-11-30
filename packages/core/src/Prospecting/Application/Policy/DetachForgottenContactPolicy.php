<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\PersonalData\Contract\Event\ContactForgotten;
use Prospecter\Core\Prospecting\Application\Contact\ConsultOrganizationsOfContacts\OrganizationOfContact;
use Prospecter\Core\Prospecting\Application\Contact\DetachForgottenContact\DetachForgottenContact;
use Prospecter\Core\Prospecting\Application\Port\OrganizationOfContactRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * When PersonalData forgets a contact, the contact leaves each organization that names it, one command per
 * organization (ADR 0243).
 */
final readonly class DetachForgottenContactPolicy implements Policy
{
    public function __construct(private OrganizationOfContactRetriever $organizationsOfContacts)
    {
    }

    /**
     * @return array<string, DetachForgottenContact> by organization
     */
    public function __invoke(ContactForgotten $event): array
    {
        $commands = [];

        foreach ($this->organizationsNaming($event) as $organization) {
            $commands[$organization->id] = new DetachForgottenContact(
                accountId: $event->accountId,
                memberId: $event->memberId,
                organizationId: $organization->id,
                contactId: $event->personId,
                executedAt: $event->occurredAt,
            );
        }

        return $commands;
    }

    /**
     * @return list<OrganizationOfContact>
     */
    private function organizationsNaming(ContactForgotten $event): array
    {
        return $this->organizationsOfContacts->ofContacts([new ContactId($event->personId)], new AccountId($event->accountId))[$event->personId] ?? [];
    }
}
