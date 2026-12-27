<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\PublicLink\ViewPublicBookingPage;

final readonly class BookingSchedule
{
    /**
     * @param list<string>                                               $channels        `call`, `videoCall`
     * @param list<array{weekday: string, from: string, to: string}>     $windows         Monday first, times HH:MM
     * @param ?string                                                    $timeZone        the clock of the windows, null until they are set
     * @param list<array{id: string, firstDay: string, lastDay: string}> $inactivePeriods
     * @param int                                                        $slotMinutes     15, 30 or 60
     */
    public function __construct(
        public string $host,
        public string $accountId,
        public bool $open,
        public array $channels,
        public array $windows,
        public ?string $timeZone,
        public array $inactivePeriods,
        public int $slotMinutes,
    ) {
    }
}
