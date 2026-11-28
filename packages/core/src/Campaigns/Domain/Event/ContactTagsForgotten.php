<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Event;

use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * A contact that PersonalData forgot took its tags with it (ADR 0138). No member did it.
 *
 * @extends DomainEvent<null>
 */
final readonly class ContactTagsForgotten extends DomainEvent
{
    public function __construct(AccountId $accountId, public ContactId $contact, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, null, $occurredAt);
    }

    public function subject(): ContactId
    {
        return $this->contact;
    }
}
