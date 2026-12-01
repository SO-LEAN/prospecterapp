<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Port;

use Prospecter\Core\Accounts\Application\Platforms\MyPlatforms;
use Prospecter\Core\Accounts\Domain\Exception\UnknownMember;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads a member's prospecting platforms without restoring the member (ADR 0088). A member who never added one has
 * none.
 */
interface MyPlatformsRetriever
{
    /**
     * @throws UnknownMember
     */
    public function of(MemberId $me): MyPlatforms;
}
