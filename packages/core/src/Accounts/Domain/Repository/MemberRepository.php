<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Repository;

use Prospecter\Core\Accounts\Domain\Exception\UnknownMember;
use Prospecter\Core\Accounts\Domain\Model\Member;
use Prospecter\Core\SharedKernel\Domain\Contact\EmailAlreadyUsed;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

interface MemberRepository
{
    /**
     * @throws UnknownMember
     */
    public function get(MemberId $id): Member;

    /**
     * @throws EmailAlreadyUsed
     */
    public function save(Member $member): void;

    /**
     * Whether a member of the account other than this one administers it, as stored.
     */
    public function isAdministeredByAnotherThan(AccountId $account, MemberId $member): bool;
}
