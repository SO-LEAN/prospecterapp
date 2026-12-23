<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Port;

use Prospecter\Core\Connectors\Domain\Exception\UnknownMember;
use Prospecter\Core\Connectors\Domain\Model\Member;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

interface AccountMembers
{
    /**
     * @throws UnknownMember
     */
    public function get(MemberId $member): Member;
}
