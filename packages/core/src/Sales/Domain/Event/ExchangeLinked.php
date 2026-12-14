<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Event;

use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * An exchange joined the opportunity's timeline. Nobody linked it when the opportunity was the only open one of the
 * exchange's organizations.
 *
 * @extends OpportunityEvent<MemberId|null>
 */
final readonly class ExchangeLinked extends OpportunityEvent
{
    public function __construct(AccountId $accountId, ?MemberId $by, OpportunityId $opportunity, public ExchangeId $exchange, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, $by, $opportunity, $occurredAt);
    }
}
