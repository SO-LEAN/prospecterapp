<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

/**
 * An exchange an organization keeps, as much of it as its follow-up needs.
 */
final readonly class TrackedExchange
{
    public function __construct(
        public ExchangeId $id,
        public ExchangeStatus $status,
        public \DateTimeImmutable $at,
        public Channel $channel,
    ) {
    }
}
