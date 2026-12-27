<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\NotAllowed;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/** The member learns why they no longer sign in (ADR 0075). */
final class RemovedMember extends NotAllowed
{
    public static function identifiedBy(MemberId $id): self
    {
        return self::because('The member was removed from the account', context: ['member' => $id->value]);
    }
}
