<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Port;

use Prospecter\Core\Accounts\Application\Account\MyAccount;
use Prospecter\Core\Accounts\Domain\Exception\RemovedMember;
use Prospecter\Core\Accounts\Domain\Exception\UnknownAccount;
use Prospecter\Core\Accounts\Domain\Exception\UnknownMember;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads a member's account without restoring the account or the member (ADR 0088). The account comes with what the
 * member may change in it (`AccountPossibilities`). A removed member has no account any more (ADR 0075).
 */
interface MyAccountRetriever
{
    /**
     * @throws UnknownMember|RemovedMember|UnknownAccount
     */
    public function of(MemberId $me): MyAccount;
}
