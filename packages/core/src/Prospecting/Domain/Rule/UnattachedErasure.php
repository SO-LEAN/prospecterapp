<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Rule;

final class UnattachedErasure
{
    public const int DAYS_KEPT = 30;

    #[\NoDiscard]
    public static function from(\DateTimeImmutable $lastMeeting, \DateTimeZone $clock): \DateTimeImmutable
    {
        return $lastMeeting->setTimezone($clock)->setTime(0, 0)->modify(sprintf('+%d days', self::DAYS_KEPT));
    }
}
