<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Event;

use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The exchange names the campaign until its own reaction forgets it, one transaction per exchange (ADR 0095).
 *
 * @extends DomainEvent<null>
 */
final readonly class ExchangeCampaignErased extends DomainEvent
{
    public function __construct(AccountId $accountId, public ExchangeId $exchange, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, null, $occurredAt);
    }

    public function subject(): ExchangeId
    {
        return $this->exchange;
    }
}
