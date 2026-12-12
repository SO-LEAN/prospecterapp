<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Port;

use Prospecter\Core\Accounts\Application\Member\Teammate;
use Prospecter\Core\Accounts\Domain\Exception\UnknownMember;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads the members of a member's account without restoring them (ADR 0088).
 */
interface MyTeamRetriever
{
    /**
     * @return list<Teammate> the members of my account, me included, in the order they were registered
     *
     * @throws UnknownMember
     */
    public function of(MemberId $me): array;
}
