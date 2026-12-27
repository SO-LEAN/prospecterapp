<?php

declare(strict_types=1);

namespace App\Booking\Persistence;

final class BookingKeys
{
    public const string PAGE = 'BOOKING_PAGE';
    public const string CODE = 'BOOKING_CODE';
    public const string RATE_LIMIT = 'RATE_LIMIT';
    public const string APPOINTMENT = 'APPOINTMENT';
    public const string SLOT = 'SLOT';

    public static function page(string $host): string
    {
        return self::PAGE.'#'.$host;
    }

    public static function code(string $code): string
    {
        return self::CODE.'#'.$code;
    }

    public static function appointment(string $id): string
    {
        return self::APPOINTMENT.'#'.$id;
    }

    public static function slotsOf(string $host): string
    {
        return self::SLOT.'S#'.$host;
    }

    public static function slot(string $start): string
    {
        return self::SLOT.'#'.$start;
    }

    public static function rateLimit(string $limited): string
    {
        return self::RATE_LIMIT.'#'.$limited;
    }
}
