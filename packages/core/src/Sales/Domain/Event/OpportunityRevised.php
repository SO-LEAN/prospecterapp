<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Event;

use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The member corrected what the opportunity carries: its name, end client, interlocutor, engagement or
 * notes.
 *
 * @extends OpportunityEvent<MemberId>
 */
final readonly class OpportunityRevised extends OpportunityEvent
{
    public function __construct(AccountId $accountId, MemberId $by, OpportunityId $opportunity, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, $by, $opportunity, $occurredAt);
    }
}
