<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Service;

use Prospecter\Core\Accounts\Domain\Exception\LastAdministrator;
use Prospecter\Core\Accounts\Domain\Model\Member;
use Prospecter\Core\Accounts\Domain\Repository\MemberRepository;

/** Keeping an administrator in each account involves all its members, which no single member reaches (ADR 0039). */
final readonly class AccountAdministrators
{
    public function __construct(private MemberRepository $members)
    {
    }

    /**
     * @throws LastAdministrator
     */
    public function ensureTheAccountKeepsOne(Member $changed): void
    {
        if (!$changed->administers() && !$this->members->isAdministeredByAnotherThan($changed->accountId(), $changed->id())) {
            throw LastAdministrator::wouldLeave();
        }
    }
}
