<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Rule;

/**
 * When the schedule takes the school holidays again. The National Education publishes a new school year's holidays
 * once a year, so twice a year is enough.
 */
final class SchoolHolidaysRenewal
{
    private const string SIX_MONTHS = '+6 months';

    #[\NoDiscard]
    public static function isDue(?\DateTimeImmutable $lastSynchronizedAt, \DateTimeImmutable $at): bool
    {
        return null === $lastSynchronizedAt || $lastSynchronizedAt->modify(self::SIX_MONTHS) <= $at;
    }
}
