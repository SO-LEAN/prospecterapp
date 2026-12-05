<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Model;

/**
 * How long each slot of a booking page lasts, in minutes. A page offers slots of one duration.
 */
enum SlotDuration: int
{
    case FifteenMinutes = 15;
    case ThirtyMinutes = 30;
    case OneHour = 60;

    public static function shortest(): self
    {
        return self::FifteenMinutes;
    }

    public static function longest(): self
    {
        return self::OneHour;
    }
}
