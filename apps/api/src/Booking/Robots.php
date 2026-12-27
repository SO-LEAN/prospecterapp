<?php

declare(strict_types=1);

namespace App\Booking;

use App\Booking\Input\BookingInput;

/** Tells a robot's form from a person's without a captcha (ADR 0164). */
final readonly class Robots
{
    private const int SHORTEST_FILLING_SECONDS = 3;

    public static function filled(BookingInput $input, \DateTimeImmutable $at): bool
    {
        return '' !== trim($input->website ?? '') || null === $input->formShownAt || self::secondsSince($input->formShownAt, $at) < self::SHORTEST_FILLING_SECONDS;
    }

    private static function secondsSince(\DateTimeImmutable $shownAt, \DateTimeImmutable $at): int
    {
        return $at->getTimestamp() - $shownAt->getTimestamp();
    }
}
