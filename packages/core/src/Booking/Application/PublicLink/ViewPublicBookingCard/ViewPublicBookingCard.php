<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\PublicLink\ViewPublicBookingCard;

/**
 * The preview card of the booking page that a public link leads to. Anyone with the link can read it without signing
 * in, a link preview robot included.
 */
final readonly class ViewPublicBookingCard
{
    public function __construct(public string $code)
    {
    }
}
