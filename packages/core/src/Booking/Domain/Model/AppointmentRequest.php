<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Language\Language;

final readonly class AppointmentRequest
{
    public function __construct(
        public AppointmentId $id,
        public BookerId $bookerId,
        public \DateTimeImmutable $slot,
        public Channel $channel,
        public Booker $booker,
        public ?string $subject,
        public ?Language $language = null,
        public SlotDuration $duration = SlotDuration::FifteenMinutes,
    ) {
    }

    #[\NoDiscard]
    public function lasting(SlotDuration $duration): self
    {
        return clone ($this, ['duration' => $duration]);
    }

    #[\NoDiscard]
    public function onTheClockOf(\DateTimeZone $clock): self
    {
        return clone ($this, ['slot' => $this->slot->setTimezone($clock)]);
    }
}
