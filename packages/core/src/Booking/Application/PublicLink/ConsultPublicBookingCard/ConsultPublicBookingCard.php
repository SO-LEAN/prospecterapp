<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\PublicLink\ConsultPublicBookingCard;

/**
 * The preview card of the booking page that a public link leads to. Anyone with the link can read it without signing
 * in, a link preview robot included.
 */
final readonly class ConsultPublicBookingCard
{
    public function __construct(public string $code)
    {
    }
}
