<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Event;

use Prospecter\Core\Connectors\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * A refusal recorded before the event carried a reason has none (ADR 0242).
 */
final readonly class PushRefused extends CalendarEntryEvent
{
    public function __construct(AccountId $accountId, ?MemberId $by, ExchangeId $exchange, public ?string $reason, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, $by, $exchange, $occurredAt);
    }
}
