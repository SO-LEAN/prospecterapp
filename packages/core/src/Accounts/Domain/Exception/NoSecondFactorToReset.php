<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\NotPossibleInItsState;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The member never turned a second factor on, or it was already reset: resetting it would change nothing.
 */
final class NoSecondFactorToReset extends NotPossibleInItsState
{
    public static function of(MemberId $member): self
    {
        return self::because('The member has no second factor to reset', context: ['member' => $member->value]);
    }
}
