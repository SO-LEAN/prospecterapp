<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Rule;

final class Asleep
{
    public const int AFTER_DAYS = 14;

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
