<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Port;

use Prospecter\Core\Accounts\Application\Platforms\MyPlatforms;
use Prospecter\Core\Accounts\Domain\Exception\UnknownMember;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

interface MyPlatformsRetriever
{
    /**
     * @throws UnknownMember
     */
    public function of(MemberId $me): MyPlatforms;
}
