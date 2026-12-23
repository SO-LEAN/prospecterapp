<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

final readonly class BookedAppointment
{
    public function __construct(
        public \DateTimeImmutable $startsAt,
        public Duration $duration,
        public Channel $channel,
        public ?string $subject,
    ) {
    }

    public function facts(): ExchangeFacts
    {
        $facts = ExchangeFacts::planned($this->channel, $this->startsAt, $this->duration, $this->subject);

        return Channel::VideoCall === $this->channel ? $facts->askingALink() : $facts;
    }
}
