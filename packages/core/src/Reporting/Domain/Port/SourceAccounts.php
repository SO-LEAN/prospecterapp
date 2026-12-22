<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Domain\Port;

use Prospecter\Core\Reporting\Domain\Exception\UnknownMember;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

interface SourceAccounts
{
    /**
     * @return iterable<AccountId>
     */
    public function all(): iterable;

    /**
     * @throws UnknownMember
     */
    public function accountOf(MemberId $member): AccountId;
}
