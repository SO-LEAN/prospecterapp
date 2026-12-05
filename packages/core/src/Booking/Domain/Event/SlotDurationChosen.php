<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Event;

/**
 * The host chose how long each slot of their page lasts.
 */
final readonly class SlotDurationChosen extends BookingPageEvent
{
}
