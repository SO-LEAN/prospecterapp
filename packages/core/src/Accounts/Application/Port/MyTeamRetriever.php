<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Port;

use Prospecter\Core\Accounts\Application\Member\MyTeam;
use Prospecter\Core\Accounts\Domain\Exception\UnknownMember;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

interface MyTeamRetriever
{
    /**
     * Me included, in the order the members were registered.
     *
     * @throws UnknownMember
     */
    public function of(MemberId $me): MyTeam;
}
