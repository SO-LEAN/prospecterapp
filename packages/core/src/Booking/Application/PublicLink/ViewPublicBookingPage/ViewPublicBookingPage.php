<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\PublicLink\ViewPublicBookingPage;

/**
 * The booking page that a public link leads to, at a given moment. Anyone with the link can read it without signing in.
 * Its slots start on the next day.
 */
final readonly class ViewPublicBookingPage
{
    public function __construct(
        public string $code,
        public \DateTimeImmutable $at,
    ) {
    }
}
