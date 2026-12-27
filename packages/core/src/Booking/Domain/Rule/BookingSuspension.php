<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Rule;

final readonly class BookingSuspension
{
    #[\NoDiscard]
    public static function isSuspended(bool $open, bool $calendarConnected): bool
    {
        return $open && !$calendarConnected;
    }
}
