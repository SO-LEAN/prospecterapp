<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\NotAllowed;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * An administrator removed the member from the account: they no longer sign in, and learn why (ADR 0075).
 */
final class RemovedMember extends NotAllowed
{
    public static function identifiedBy(MemberId $id): self
    {
        return self::because('The member was removed from the account', context: ['member' => $id->value]);
    }
}
