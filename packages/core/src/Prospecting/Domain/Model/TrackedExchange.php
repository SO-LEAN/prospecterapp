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
        public Direction $direction,
    ) {
    }

    /**
     * The contact answered: a message received, or a call, a meeting or a video call that took place.
     */
    public function isAConversation(): bool
    {
        return ExchangeStatus::Done === $this->status && (Direction::Inbound === $this->direction || $this->channel->isSpoken());
    }
}
