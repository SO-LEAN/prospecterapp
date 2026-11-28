<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Event;

use Prospecter\Core\Campaigns\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * An organization that the account no longer prospects took its tags with it (ADR 0138). No member did it.
 *
 * @extends DomainEvent<null>
 */
final readonly class OrganizationTagsForgotten extends DomainEvent
{
    public function __construct(AccountId $accountId, public OrganizationId $organization, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, null, $occurredAt);
    }

    public function subject(): OrganizationId
    {
        return $this->organization;
    }
}
