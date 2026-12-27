<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Rule;

final class ExchangeChronology
{
    #[\NoDiscard]
    public static function listedAt(\DateTimeImmutable $occurredAt, ?\DateTimeImmutable $cancelledAt): \DateTimeImmutable
    {
        return null !== $cancelledAt && $cancelledAt < $occurredAt ? $cancelledAt : $occurredAt;
    }
}
