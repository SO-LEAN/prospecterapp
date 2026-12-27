<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\PublicLink;

/** It holds no slot, since the platforms keep a preview for days (ADR 0259). */
final readonly class PublicBookingCard
{
    /**
     * @param list<string> $channels    `call`, `videoCall`
     * @param ?int         $slotMinutes 15, 30 or 60
     */
    public function __construct(
        public bool $open,
        public ?string $hostId,
        public array $channels,
        public ?int $slotMinutes,
    ) {
    }

    public static function unavailable(): self
    {
        return new self(false, null, [], null);
    }
}
