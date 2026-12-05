<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Exception;

use Prospecter\Core\Booking\Domain\Model\SlotDuration;
use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

/**
 * A window lasts at least as long as a slot of its page, so it holds at least one slot.
 */
final class WindowTooShort extends BusinessRuleViolation
{
    public static function holdsNoSlotOf(SlotDuration $duration): self
    {
        return self::because(sprintf('A window must last at least %d minutes', $duration->value), 'windows', context: ['minutes' => (string) $duration->value]);
    }
}
