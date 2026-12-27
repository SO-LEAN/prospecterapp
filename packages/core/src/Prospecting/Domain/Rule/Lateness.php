<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Rule;

use Prospecter\Core\Prospecting\Domain\Model\Due;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\Slot;

final class Lateness
{
    #[\NoDiscard]
    public static function ofExchange(ExchangeStatus $status, Slot $slot, \DateTimeImmutable $at): bool
    {
        return ExchangeStatus::Planned === $status && $slot->hasEndedBy($at);
    }

    #[\NoDiscard]
    public static function ofToDo(Due $due, bool $done, \DateTimeImmutable $at): bool
    {
        return !$done && $due->hasPassedBy($at);
    }
}
