<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Event;

use Prospecter\Core\Connectors\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The provider refused the push for good. The holder decides whether to push the exchange again. The event carries the
 * reason its entry keeps. A refusal recorded before it carried one is read back without a reason (ADR 0242).
 */
final readonly class PushRefused extends CalendarEntryEvent
{
    public function __construct(AccountId $accountId, ?MemberId $by, ExchangeId $exchange, public ?string $reason, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, $by, $exchange, $occurredAt);
    }
}
