<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Event;

use Prospecter\Core\Connectors\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * What happened to an exchange's push into its holder's calendar. It names the member who asked for it, and nobody when
 * the push reacts to another context's facts (ADR 0231).
 *
 * @extends DomainEvent<MemberId|null>
 */
abstract readonly class CalendarEntryEvent extends DomainEvent
{
    public function __construct(AccountId $accountId, ?MemberId $by, public ExchangeId $exchange, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, $by, $occurredAt);
    }

    public function subject(): ExchangeId
    {
        return $this->exchange;
    }
}
