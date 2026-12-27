<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Event;

use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The event names nobody as its author when the system acted (ADR 0231).
 *
 * @template-covariant TBy of MemberId|null = MemberId
 *
 * @extends DomainEvent<TBy>
 */
abstract readonly class ExchangeEvent extends DomainEvent
{
    /**
     * @phpstan-param TBy $by
     */
    public function __construct(AccountId $accountId, ?MemberId $by, public ExchangeId $exchange, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, $by, $occurredAt);
    }

    public function subject(): ExchangeId
    {
        return $this->exchange;
    }
}
