<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Event;

use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * What happened to an opportunity. It groups its events by subject; it never leaves Sales.
 *
 * @template-covariant TBy of MemberId|null = MemberId
 *
 * @extends DomainEvent<TBy>
 */
abstract readonly class OpportunityEvent extends DomainEvent
{
    /**
     * @param TBy $by
     */
    public function __construct(AccountId $accountId, ?MemberId $by, public OpportunityId $opportunity, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, $by, $occurredAt);
    }

    public function subject(): OpportunityId
    {
        return $this->opportunity;
    }
}
