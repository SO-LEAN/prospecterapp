<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Model;

use Prospecter\Core\Connectors\Domain\Exception\InvalidCatchUpPeriod;

/**
 * How far back a catch-up reads the mailbox: the last 12, 24 or 36 months, or the whole mailbox (ADR 0176).
 */
enum MailCatchUpPeriod: string
{
    case Last12Months = 'last12Months';
    case Last24Months = 'last24Months';
    case Last36Months = 'last36Months';
    case WholeMailbox = 'wholeMailbox';

    /**
     * @throws InvalidCatchUpPeriod
     */
    public static function named(string $name): self
    {
        return self::tryFrom($name) ?? throw InvalidCatchUpPeriod::named($name);
    }

    /** The moment the period starts, before `$at`. None for the whole mailbox. */
    #[\NoDiscard]
    public function since(\DateTimeImmutable $at): ?\DateTimeImmutable
    {
        return match ($this) {
            self::Last12Months => $at->modify('-12 months'),
            self::Last24Months => $at->modify('-24 months'),
            self::Last36Months => $at->modify('-36 months'),
            self::WholeMailbox => null,
        };
    }
}
