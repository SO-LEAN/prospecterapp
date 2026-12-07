<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\PublicLink;

/**
 * A booking page as anyone with its link reads it, without signing in: who the booker meets, how, and the host's slots
 * on the host's clock. A taken slot says only that it is taken, never why. A page that offers nothing shows nothing, and
 * does not say why.
 */
final readonly class PublicBookingPage
{
    /**
     * @param list<string>                                                             $channels    `call`, `videoCall`
     * @param ?string                                                                  $timeZone    the host's clock, on which the days and the slots are given
     * @param list<array{day: string, slots: list<array{start: string, taken: bool}>}> $days        the days from tomorrow, on the host's clock (YYYY-MM-DD), each with its slots: their start (ISO 8601) and whether they are taken
     * @param ?int                                                                     $slotMinutes how long each slot lasts: 15, 30 or 60
     */
    public function __construct(
        public bool $open,
        public ?PublicHost $host,
        public array $channels,
        public ?string $timeZone,
        public array $days,
        public ?int $slotMinutes,
    ) {
    }

    public static function unavailable(): self
    {
        return new self(false, null, [], null, [], null);
    }
}
