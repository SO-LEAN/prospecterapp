<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Rule;

/**
 * Tells whether an open opportunity sleeps: nothing happened to it for more than a number of days.
 */
final class Asleep
{
    public const int AFTER_DAYS = 14;

    /**
     * The days from the day of its last activity to the day of the reading, both on the reader's calendar, once they are
     * more than the given days. Null while it is awake, as when an activity is still to come.
     */
    #[\NoDiscard]
    public static function forDays(\DateTimeImmutable $lastActivityAt, \DateTimeImmutable $at, int $afterDays): ?int
    {
        $sinceLastActivity = self::dayOf($lastActivityAt->setTimezone($at->getTimezone()))->diff(self::dayOf($at));
        $days = $sinceLastActivity->invert ? 0 : (int) $sinceLastActivity->days;

        return $days > $afterDays ? $days : null;
    }

    private static function dayOf(\DateTimeImmutable $moment): \DateTimeImmutable
    {
        return $moment->setTime(0, 0);
    }
}
