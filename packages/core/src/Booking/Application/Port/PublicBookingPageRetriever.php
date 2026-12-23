<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\Port;

use Prospecter\Core\Booking\Application\PublicLink\ViewPublicBookingPage\BookingSchedule;

/** Reads without restoring (ADR 0088). A former code, or one nobody drew, leads to no page. */
interface PublicBookingPageRetriever
{
    public function byCode(string $code): ?BookingSchedule;
}
