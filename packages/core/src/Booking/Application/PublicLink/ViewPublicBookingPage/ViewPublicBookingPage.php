<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\PublicLink\ViewPublicBookingPage;

final readonly class ViewPublicBookingPage
{
    public function __construct(
        public string $code,
        public \DateTimeImmutable $at,
    ) {
    }
}
