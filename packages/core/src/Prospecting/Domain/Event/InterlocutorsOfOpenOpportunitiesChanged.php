<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Event;

use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * An opportunity still open with the organization names these contacts as its interlocutor, or no longer does. Their
 * place in the contacts' list changes with it.
 *
 * @extends DomainEvent<null>
 */
final readonly class InterlocutorsOfOpenOpportunitiesChanged extends DomainEvent
{
    /**
     * @param list<ContactId> $contacts
     */
    public function __construct(AccountId $accountId, public OrganizationId $organization, public array $contacts, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, null, $occurredAt);
    }

    public function subject(): OrganizationId
    {
        return $this->organization;
    }
}
