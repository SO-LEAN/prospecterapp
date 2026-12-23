<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\PublicLink\ViewPublicBookingCard;

final readonly class ViewPublicBookingCard
{
    public function __construct(public string $code)
    {
    }
}
