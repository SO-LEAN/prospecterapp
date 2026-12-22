<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Rule;

use Prospecter\Core\Campaigns\Domain\Model\Fact;

/**
 * The facts arrive in any order, and possibly more than once (ADR 0099, 0141).
 */
final class FactSuccession
{
    #[\NoDiscard]
    public static function replaces(Fact $received, ?Fact $known): bool
    {
        return self::succeeds($received, $known, static fn (int $received, int $known): bool => $received > $known);
    }

    #[\NoDiscard]
    public static function replacesAsRebuilt(Fact $rebuilt, ?Fact $known): bool
    {
        return self::succeeds($rebuilt, $known, static fn (int $rebuilt, int $known): bool => $rebuilt >= $known);
    }

    /**
     * @param \Closure(int, int): bool $isLater
     */
    private static function succeeds(Fact $received, ?Fact $known, \Closure $isLater): bool
    {
        return match (true) {
            null === $known => true,
            !$known->present => false,
            !$received->present => true,
            default => $isLater($received->revision, $known->revision),
        };
    }
}
