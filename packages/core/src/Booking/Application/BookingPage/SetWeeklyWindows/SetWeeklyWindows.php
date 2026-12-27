<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\BookingPage\SetWeeklyWindows;

final readonly class SetWeeklyWindows
{
    /**
     * @param list<array{weekday: string, from: string, to: string}> $windows  times HH:MM
     * @param string                                                 $timeZone an IANA name
     */
    public function __construct(
        public string $memberId,
        public array $windows,
        public string $timeZone,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
