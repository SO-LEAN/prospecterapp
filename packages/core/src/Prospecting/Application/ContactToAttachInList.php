<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application;

final readonly class ContactToAttachInList
{
    /**
     * @param \DateTimeImmutable $erasableFrom the start of a day, on the last meeting's clock
     */
    public function __construct(
        public string $personId,
        public \DateTimeImmutable $lastMeetingAt,
        public \DateTimeImmutable $erasableFrom,
    ) {
    }
}
