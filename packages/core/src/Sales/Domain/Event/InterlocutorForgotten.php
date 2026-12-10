<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Event;

use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The opportunity no longer names its interlocutor, whom PersonalData forgot (ADR 0041). No member did it.
 *
 * @extends OpportunityEvent<null>
 */
final readonly class InterlocutorForgotten extends OpportunityEvent
{
    public function __construct(AccountId $accountId, OpportunityId $opportunity, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, null, $opportunity, $occurredAt);
    }
}
