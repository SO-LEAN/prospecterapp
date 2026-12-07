<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\PublicLink;

/**
 * What a public link's preview card shows: who the booker would meet, and how. It holds no slot, because the platforms
 * keep a preview for days. A link that offers nothing names nobody, and does not say why.
 */
final readonly class PublicBookingCard
{
    /**
     * @param list<string> $channels    `call`, `videoCall`
     * @param ?int         $slotMinutes how long each slot lasts: 15, 30 or 60
     */
    public function __construct(
        public bool $open,
        public ?PublicHost $host,
        public array $channels,
        public ?int $slotMinutes,
    ) {
    }

    public static function unavailable(): self
    {
        return new self(false, null, [], null);
    }
}
