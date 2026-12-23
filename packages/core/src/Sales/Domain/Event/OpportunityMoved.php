<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Event;

use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * @extends OpportunityEvent<MemberId>
 */
final readonly class OpportunityMoved extends OpportunityEvent
{
    public function __construct(AccountId $accountId, MemberId $by, OpportunityId $opportunity, public string $from, public string $to, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, $by, $opportunity, $occurredAt);
    }
}
