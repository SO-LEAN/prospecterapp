<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

final readonly class TrackedExchange
{
    public function __construct(
        public ExchangeId $id,
        public ExchangeStatus $status,
        public \DateTimeImmutable $at,
        public Channel $channel,
        public Direction $direction,
    ) {
    }

    public function isAConversation(): bool
    {
        return ExchangeStatus::Done === $this->status && (Direction::Inbound === $this->direction || $this->channel->isSpoken());
    }
}
