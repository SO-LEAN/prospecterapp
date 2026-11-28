<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Event;

/**
 * The host's first action on their booking page set it up: closed, without windows, channels or link.
 */
final readonly class BookingPageSetUp extends BookingPageEvent
{
}
