<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Domain\Rule;

use Prospecter\Core\Reporting\Domain\Model\Fact;

/**
 * The facts arrive in any order, possibly more than once (ADR 0099).
 */
final class FactSuccession
{
    #[\NoDiscard]
    public static function replaces(Fact $received, ?Fact $known): bool
    {
        return match (true) {
            null === $known => true,
            !$known->present => false,
            !$received->present => true,
            default => $received->revision > $known->revision,
        };
    }
}
