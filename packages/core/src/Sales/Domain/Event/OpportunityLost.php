<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Event;

use Prospecter\Core\Sales\Domain\Model\LossReason;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The opportunity was lost, for a reason. Nobody lost it when the organization it deals with stopped being prospected.
 *
 * @extends OpportunityEvent<MemberId|null>
 */
final readonly class OpportunityLost extends OpportunityEvent
{
    public function __construct(AccountId $accountId, ?MemberId $by, OpportunityId $opportunity, public LossReason $reason, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, $by, $opportunity, $occurredAt);
    }
}
